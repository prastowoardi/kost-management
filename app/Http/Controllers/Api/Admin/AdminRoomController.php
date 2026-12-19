<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\LogHelper;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Room;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminRoomController extends Controller
{
    public function index()
    {
        return Room::with(['activeTenant', 'facilities'])
            ->orderBy('room_number')
            ->get();
    }

    public function facilities()
    {
        $facilities = Facility::where('type', 'room')
            ->orderBy('name')
            ->get(['id', 'uuid', 'name', 'description', 'type', 'quantity', 'condition']);

        return response()->json([
            'status' => 'success',
            'data' => $facilities,
        ]);
    }

    public function show($uuid)
    {
        $room = Room::where(is_numeric($uuid) ? 'id' : 'uuid', $uuid)
            ->with(['activeTenant.user', 'facilities', 'payments' => function ($q) {
                $q->latest()->limit(5);
            }])
            ->firstOrFail();

        return response()->json([
            'status' => 'success',
            'data' => $room,
        ]);
    }

    public function store(Request $request)
    {
        $imagePaths = [];

        try {
            $validated = $request->validate([
                'room_number' => 'required|unique:rooms,room_number',
                'type' => 'required|in:singlenoac,singleac,shared',
                'price' => 'required|numeric|min:0',
                'capacity' => 'required|integer|min:1',
                'status' => 'nullable|in:available,occupied,maintenance',
                'size' => 'nullable|numeric|min:0',
                'description' => 'nullable|string',
                'facilities' => 'nullable|array',
                'images' => 'nullable|array|max:5',
                'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
                'new_images' => 'nullable|array|max:5',
                'new_images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
            ]);

            $uploadedFiles = $request->file('new_images', $request->file('images', []));
            foreach ($uploadedFiles as $image) {
                $imagePaths[] = $image->store('rooms');
            }

            $validated['images'] = $imagePaths;
            $validated['status'] = $validated['status'] ?? 'available';

            unset($validated['facilities'], $validated['new_images']);

            $room = Room::create($validated);

            $facilityIds = $this->resolveFacilityIds($request->input('facilities', []));
            if (! empty($facilityIds)) {
                $room->facilities()->attach($facilityIds);
            }

            LogHelper::log('CREATE_ROOM_API', "Menambah kamar {$room->room_number} via API", $room);

            return response()->json([
                'status' => 'success',
                'message' => 'Kamar berhasil ditambahkan!',
                'data' => $room->fresh()->load(['activeTenant.user', 'facilities']),
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first() ?? 'Data tidak valid',
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            foreach ($imagePaths as $storedPath) {
                Storage::delete($storedPath);
            }

            LogHelper::logError('CREATE_ROOM_API_FAILED', 'Gagal menambah kamar via API', $e);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menambah kamar',
            ], 500);
        }
    }

    public function update(Request $request, $uuid)
    {
        $newlyUploaded = [];
        $imagesToDelete = [];

        try {
            $room = Room::where(is_numeric($uuid) ? 'id' : 'uuid', $uuid)->firstOrFail();

            $validated = $request->validate([
                'room_number' => 'required|unique:rooms,room_number,'.$room->id,
                'type' => 'required|in:singlenoac,singleac,shared',
                'price' => 'required|numeric|min:0',
                'capacity' => 'required|integer|min:1',
                'status' => 'required|in:available,occupied,maintenance',
                'size' => 'nullable|numeric|min:0',
                'description' => 'nullable|string',
                'facilities' => 'nullable|array',
                'sync_facilities' => 'nullable|boolean',
                'keep_images' => 'nullable|array',
                'keep_images.*' => 'string',
                'sync_images' => 'nullable|boolean',
                'new_images' => 'nullable|array|max:5',
                'new_images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
                'images' => 'nullable|array|max:5',
                'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
            ]);

            $oldImages = $this->normalizeImages($room->images);

            if ($request->hasFile('images')) {
                $imagesToDelete = $oldImages;
                $newImages = [];
                foreach ($request->file('images') as $image) {
                    $path = $image->store('rooms');
                    $newImages[] = $path;
                    $newlyUploaded[] = $path;
                }
                $validated['images'] = $newImages;
            } elseif ($request->boolean('sync_images') || $request->has('keep_images') || $request->hasFile('new_images')) {
                $requestedKeep = array_map('strval', (array) $request->input('keep_images', []));
                $keepImages = array_values(array_intersect($oldImages, $requestedKeep));
                $newFiles = $request->file('new_images', []);

                if (count($keepImages) + count($newFiles) > 5) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Maksimal total 5 foto kamar.',
                    ], 422);
                }

                $imagesToDelete = array_diff($oldImages, $keepImages);

                $finalImages = $keepImages;
                foreach ($newFiles as $image) {
                    $path = $image->store('rooms');
                    $finalImages[] = $path;
                    $newlyUploaded[] = $path;
                }
                $validated['images'] = $finalImages;
            }

            unset(
                $validated['facilities'],
                $validated['sync_facilities'],
                $validated['keep_images'],
                $validated['sync_images'],
                $validated['new_images']
            );

            $before = $room->toArray();
            $room->update($validated);

            if ($request->has('facilities') || $request->boolean('sync_facilities')) {
                $facilityIds = $this->resolveFacilityIds($request->input('facilities', []));
                $room->facilities()->sync($facilityIds);
            }

            foreach ($imagesToDelete as $deletedImage) {
                if (Storage::exists($deletedImage)) {
                    Storage::delete($deletedImage);
                }
            }

            $after = $room->fresh()->toArray();

            LogHelper::log(
                'UPDATE_ROOM_API',
                "Mengupdate kamar {$room->room_number} via API",
                $room,
                ['before' => $before, 'after' => $after]
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Kamar berhasil diupdate!',
                'data' => $room->fresh()->load(['activeTenant.user', 'facilities']),
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan',
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first() ?? 'Data tidak valid',
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            foreach ($newlyUploaded as $storedPath) {
                Storage::delete($storedPath);
            }

            LogHelper::logError('UPDATE_ROOM_API_FAILED', 'Gagal update kamar', $e);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengupdate kamar',
            ], 500);
        }
    }

    public function updateStatus(Request $request, $uuid)
    {
        try {
            $room = Room::where(is_numeric($uuid) ? 'id' : 'uuid', $uuid)->firstOrFail();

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

            return response()->json([
                'status' => 'success',
                'message' => 'Status kamar berhasil diupdate!',
                'data' => $room->fresh(),
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan',
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first() ?? 'Status tidak valid',
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            LogHelper::logError('UPDATE_ROOM_STATUS_FAILED', 'Gagal update status kamar via API', $e);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengupdate status kamar',
            ], 500);
        }
    }

    public function destroy($uuid)
    {
        try {
            $room = Room::where(is_numeric($uuid) ? 'id' : 'uuid', $uuid)
                ->with('activeTenant')
                ->firstOrFail();

            if ($room->activeTenant) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tidak dapat menghapus kamar yang masih ditempati',
                ], 422);
            }

            $deletedData = $room->toArray();
            $room->delete();

            LogHelper::log('DELETE_ROOM_API', "Menghapus kamar {$deletedData['room_number']} via API", null, [
                'deleted' => $deletedData,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Kamar berhasil dihapus!',
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamar tidak ditemukan',
            ], 404);
        } catch (Throwable $e) {
            LogHelper::logError('DELETE_ROOM_API_FAILED', 'Gagal menghapus kamar via API', $e);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghapus kamar',
            ], 500);
        }
    }

    private function normalizeImages($images): array
    {
        if (is_string($images)) {
            $decoded = json_decode($images, true);
            $images = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($images)) {
            return [];
        }

        return array_values(array_filter($images, fn ($item) => is_string($item) && $item !== ''));
    }

    private function resolveFacilityIds($inputs): array
    {
        $items = array_values(array_filter((array) $inputs, fn ($v) => $v !== null && $v !== ''));
        if (empty($items)) {
            return [];
        }

        $numericIds = array_values(array_filter($items, 'is_numeric'));

        return Facility::whereIn('uuid', $items)
            ->when(! empty($numericIds), fn ($q) => $q->orWhereIn('id', $numericIds))
            ->pluck('id')
            ->all();
    }
}
