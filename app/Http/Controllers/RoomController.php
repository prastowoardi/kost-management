<?php

namespace App\Http\Controllers;

use App\Helpers\LogHelper;
use App\Models\Facility;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $rooms = Room::with(['activeTenant', 'facilities'])
            ->when($request->search, fn ($q) => $q->where('room_number', 'like', '%'.$request->search.'%'))
            ->when($request->type, fn ($q) => $q->where('type', $request->type))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->price_min, fn ($q) => $q->where('price', '>=', $request->price_min))
            ->when($request->price_max, fn ($q) => $q->where('price', '<=', $request->price_max))
            ->orderBy('room_number')
            ->paginate(10);

        return view('rooms.index', compact('rooms'));
    }

    public function create()
    {
        $facilities = Facility::where('type', 'room')->get();

        return view('rooms.create', compact('facilities'));
    }

    public function store(Request $request)
    {
        $imagePaths = [];

        try {
            $validated = $request->validate([
                'room_number' => 'required|unique:rooms',
                'type' => 'required|in:singlenoac,singleac,shared',
                'price' => 'required|numeric|min:0',
                'capacity' => 'required|integer|min:1',
                'size' => 'nullable|numeric|min:0',
                'description' => 'nullable|string',
                'facilities' => 'nullable|array',
                'images' => 'nullable|array|max:5',
                'images.*' => 'image|mimes:jpeg,png,jpg|max:5120',
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    $imagePaths[] = $image->store('rooms');
                }
            }

            $validated['images'] = $imagePaths;

            $room = Room::create($validated);

            if ($request->has('facilities')) {
                $room->facilities()->attach($request->facilities);
            }

            LogHelper::log('CREATE_ROOM', "Menambah kamar {$room->room_number}", $room);

            return redirect()->route('rooms.index')
                ->with('success', 'Kamar berhasil ditambahkan');
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            foreach ($imagePaths as $storedPath) {
                Storage::delete($storedPath);
            }

            LogHelper::logError(
                'CREATE_ROOM_FAILED',
                'Gagal menambah kamar',
                $e,
                ['room_number' => $request->room_number]
            );

            return back()->with('error', 'Gagal menambah kamar')->withInput();
        }
    }

    public function show(Room $room)
    {
        $room->load([
            'activeTenant',
            'facilities',
            'payments',
            'complaints',
            'tenants' => fn ($q) => $q->with('payments')->orderBy('entry_date'),
        ]);

        return view('rooms.show', compact('room'));
    }

    public function edit(Room $room)
    {
        $facilities = Facility::where('type', 'room')->get();
        $selectedFacilities = $room->facilities->pluck('id')->toArray();

        return view('rooms.edit', compact('room', 'facilities', 'selectedFacilities'));
    }

    public function update(Request $request, Room $room)
    {
        $newlyUploaded = [];

        try {
            $validated = $request->validate([
                'room_number' => 'required|unique:rooms,room_number,'.$room->id,
                'type' => 'required|in:singlenoac,singleac,shared',
                'price' => 'required|numeric|min:0',
                'capacity' => 'required|integer|min:1',
                'status' => 'required|in:available,occupied,maintenance',
                'size' => 'nullable|numeric|min:0',
                'description' => 'nullable|string',
                'facilities' => 'nullable|array',
                'keep_images' => 'nullable|array',
                'new_images' => 'nullable|array|max:5',
                'new_images.*' => 'image|mimes:jpeg,png,jpg|max:5120',
            ]);

            $oldImages = is_string($room->images)
                ? (json_decode($room->images, true) ?: [])
                : (is_array($room->images) ? $room->images : []);

            $requestedKeep = array_map('strval', (array) $request->input('keep_images', []));
            $keepImages = array_values(array_intersect($oldImages, $requestedKeep));
            $deletedImages = array_diff($oldImages, $keepImages);

            $finalImages = $keepImages;

            if ($request->hasFile('new_images')) {
                foreach ($request->file('new_images') as $image) {
                    $path = $image->store('rooms');
                    $finalImages[] = $path;
                    $newlyUploaded[] = $path;
                }
            }

            $validated['images'] = $finalImages;

            unset($validated['keep_images'], $validated['new_images']);

            $before = $room->toArray();
            $room->update($validated);
            $after = $room->fresh()->toArray();

            foreach ($deletedImages as $deletedImage) {
                if (Storage::exists($deletedImage)) {
                    Storage::delete($deletedImage);
                }
            }

            if ($request->has('facilities')) {
                $room->facilities()->sync($request->facilities);
            } else {
                $room->facilities()->detach();
            }

            LogHelper::log('UPDATE_ROOM', "Mengubah kamar {$room->room_number}", $room, [
                'before' => $before,
                'after' => $after,
            ]);

            return redirect()->route('rooms.show', $room)
                ->with('success', 'Kamar berhasil diupdate!');
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            foreach ($newlyUploaded as $storedPath) {
                Storage::delete($storedPath);
            }

            LogHelper::logError('UPDATE_ROOM_FAILED', "Gagal update kamar #{$room->id}", $e);

            return back()->with('error', 'Gagal mengupdate kamar')->withInput();
        }
    }

    public function destroy(Room $room)
    {
        if ($room->activeTenant) {
            LogHelper::logError(
                'DELETE_ROOM_FAILED',
                "Gagal hapus kamar {$room->room_number}: masih ditempati"
            );

            return redirect()->route('rooms.index')
                ->with('error', 'Tidak dapat menghapus kamar yang masih ditempati');
        }

        try {
            $deletedData = $room->toArray();
            $room->delete();

            LogHelper::log('DELETE_ROOM', "Menghapus kamar {$deletedData['room_number']}", null, [
                'deleted' => $deletedData,
            ]);

            return redirect()->route('rooms.index')
                ->with('success', 'Kamar berhasil dihapus');
        } catch (Throwable $e) {
            LogHelper::logError(
                'DELETE_ROOM_FAILED',
                "Gagal hapus kamar {$room->room_number}",
                $e
            );

            return back()->with('error', 'Gagal menghapus kamar');
        }
    }

    public function updateStatus(Request $request, Room $room)
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:available,occupied,maintenance',
            ]);

            $before = $room->toArray();
            $room->update($validated);
            $after = $room->fresh()->toArray();

            LogHelper::log('UPDATE_ROOM_STATUS', "Mengubah status kamar {$room->room_number} dari {$before['status']} ke {$after['status']}", $room, [
                'before' => $before,
                'after' => $after,
            ]);

            return redirect()->back()
                ->with('success', 'Status kamar berhasil diupdate');
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            LogHelper::logError('UPDATE_ROOM_STATUS_FAILED', "Gagal update status kamar #{$room->id}", $e);

            return back()->with('error', 'Gagal memperbarui status kamar');
        }
    }
}
