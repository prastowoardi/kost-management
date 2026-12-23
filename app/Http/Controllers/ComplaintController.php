<?php

namespace App\Http\Controllers;

use App\Helpers\LogHelper;
use App\Helpers\NotificationHelper;
use App\Models\Complaint;
use App\Models\ComplaintImage;
use App\Models\Tenant;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ComplaintController extends Controller
{
    public function __construct(
        private PushNotificationService $pushNotification,
    ) {}

    public function index(Request $request)
    {
        $complaints = Complaint::with(['tenant', 'room'])
            ->when($request->search, fn ($q) => $q->where('title', 'like', '%'.$request->search.'%'))
            ->when($request->category, fn ($q) => $q->where('category', $request->category))
            ->when($request->priority, fn ($q) => $q->where('priority', $request->priority))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('complaints.index', compact('complaints'));
    }

    public function create()
    {
        $tenants = Tenant::where('status', 'active')->with('room')->get();

        return view('complaints.create', compact('tenants'));
    }

    public function store(Request $request)
    {
        $storedPaths = [];

        try {
            $validated = $request->validate([
                'tenant_id' => 'required|exists:tenants,id',
                'title' => 'required|string|max:255',
                'description' => 'required|string',
                'category' => 'required|in:facility,cleanliness,security,other',
                'priority' => 'required|in:low,medium,high',
                'images' => 'nullable|array|max:5',
                'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
            ]);

            $tenant = Tenant::with('room')->findOrFail($validated['tenant_id']);
            $validated['room_id'] = $tenant->room_id;
            unset($validated['images']);

            $complaint = DB::transaction(function () use ($request, $validated, &$storedPaths) {
                $complaint = Complaint::create($validated);

                if ($request->hasFile('images')) {
                    foreach ($request->file('images') as $image) {
                        $path = $image->store('complaints');
                        $storedPaths[] = $path;

                        ComplaintImage::create([
                            'complaint_id' => $complaint->id,
                            'image_path' => $path,
                        ]);
                    }
                }

                return $complaint;
            });

            LogHelper::log('CREATE_COMPLAINT', "Menambah keluhan: {$complaint->title}", $complaint);

            NotificationHelper::create(
                'keluhan_baru',
                'Keluhan Baru: '.$validated['title'],
                'Dari '.$tenant->name.' (Kamar '.($tenant->room?->room_number ?? '-').')',
                route('complaints.show', $complaint)
            );

            return redirect()->route('complaints.index')
                ->with('success', 'Keluhan berhasil ditambahkan');
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            foreach ($storedPaths as $storedPath) {
                Storage::delete($storedPath);
            }

            LogHelper::logError(
                'CREATE_COMPLAINT_FAILED',
                'Gagal menambah keluhan dari web',
                $e,
                ['title' => $request->title, 'tenant_id' => $request->tenant_id]
            );

            return back()->with('error', 'Gagal menambah keluhan')->withInput();
        }
    }

    public function show($id)
    {
        $complaint = Complaint::with(['images', 'tenant', 'room'])->where('uuid', $id)->firstOrFail();

        return view('complaints.show', compact('complaint'));
    }

    public function edit(Complaint $complaint)
    {
        $tenants = Tenant::where('status', 'active')->with('room')->get();

        return view('complaints.edit', compact('complaint', 'tenants'));
    }

    public function update(Request $request, Complaint $complaint)
    {
        $newlyStored = [];
        $filesToDelete = [];

        try {
            $validated = $request->validate([
                'tenant_id' => 'required|exists:tenants,id',
                'title' => 'required|string|max:255',
                'description' => 'required|string',
                'category' => 'required|in:facility,cleanliness,security,other',
                'priority' => 'required|in:low,medium,high',
                'status' => 'required|in:open,in_progress,resolved,closed',
                'response' => 'nullable|string',
                'resolved_date' => 'nullable|date',
                'images' => 'nullable|array|max:5',
                'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
                'remove_images' => 'nullable|array',
            ]);

            $tenant = Tenant::findOrFail($validated['tenant_id']);
            $validated['room_id'] = $tenant->room_id;
            $newStatus = $validated['status'];
            unset($validated['images'], $validated['remove_images']);

            if ($newStatus == 'resolved' || $newStatus == 'closed') {
                $validated['resolved_date'] = now();
            } else {
                $validated['resolved_date'] = null;
            }

            $removeValues = array_map('strval', (array) $request->input('remove_images', []));
            $existingImages = $complaint->images()->get();
            $toRemove = empty($removeValues)
                ? collect()
                : $existingImages->filter(fn (ComplaintImage $img) => in_array($img->image_path, $removeValues, true)
                    || in_array((string) $img->id, $removeValues, true)
                    || in_array((string) $img->uuid, $removeValues, true));

            $remainingCount = $existingImages->count() - $toRemove->count();
            $newFiles = $request->file('images', []);

            if ($remainingCount + count($newFiles) > 5) {
                return back()->with('error', 'Maksimal 5 foto!')->withInput();
            }

            $before = $complaint->toArray();

            DB::transaction(function () use ($complaint, $validated, $toRemove, $newFiles, &$newlyStored, &$filesToDelete) {
                foreach ($toRemove as $img) {
                    $filesToDelete[] = $img->image_path;
                    $img->delete();
                }

                foreach ($newFiles as $image) {
                    $path = $image->store('complaints');
                    $newlyStored[] = $path;

                    ComplaintImage::create([
                        'complaint_id' => $complaint->id,
                        'image_path' => $path,
                    ]);
                }

                $complaint->update($validated);
            });

            foreach ($filesToDelete as $oldPath) {
                if ($oldPath) {
                    Storage::delete($oldPath);
                }
            }

            $after = $complaint->fresh()->toArray();

            LogHelper::log('UPDATE_COMPLAINT', "Mengubah keluhan: {$complaint->title}", $complaint, [
                'before' => $before,
                'after' => $after,
            ]);

            return redirect()->route('complaints.index')
                ->with('success', 'Keluhan berhasil diupdate');
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            foreach ($newlyStored as $storedPath) {
                Storage::delete($storedPath);
            }

            LogHelper::logError(
                'UPDATE_COMPLAINT_FAILED',
                "Gagal update keluhan #{$complaint->id}",
                $e
            );

            return back()->with('error', 'Gagal mengupdate keluhan')->withInput();
        }
    }

    public function destroy(Complaint $complaint)
    {
        try {
            $deletedData = $complaint->toArray();
            $complaint->delete();

            LogHelper::log('DELETE_COMPLAINT', "Menghapus keluhan: {$deletedData['title']}", null, [
                'deleted' => $deletedData,
            ]);

            return redirect()->route('complaints.index')
                ->with('success', 'Keluhan berhasil dihapus');
        } catch (Throwable $e) {
            LogHelper::logError(
                'DELETE_COMPLAINT_FAILED',
                "Gagal hapus keluhan #{$complaint->id}",
                $e
            );

            return back()->with('error', 'Gagal menghapus keluhan');
        }
    }

    public function updateStatus(Request $request, Complaint $complaint)
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:open,in_progress,resolved,closed',
                'response' => 'nullable|string',
            ]);

            if ($validated['status'] == 'resolved' || $validated['status'] == 'closed') {
                $validated['resolved_date'] = now();
            }

            $complaint->update($validated);

            $user = $complaint->tenant?->user;

            if ($user && $user->expo_push_token) {
                $this->pushNotification->sendComplaintUpdate(
                    $user->expo_push_token,
                    $complaint->title,
                    $validated['status'],
                    $validated['response'] ?? null,
                    $complaint->id
                );
            }

            LogHelper::log(
                'RESPOND_COMPLAINT',
                "Merespon keluhan #{$complaint->id}: {$complaint->title}",
                $complaint,
                ['status_baru' => $request->status, 'respon' => $request->response]
            );

            return redirect()->back()
                ->with('success', 'Status keluhan berhasil diupdate & Notifikasi dikirim');
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            LogHelper::logError(
                'RESPOND_COMPLAINT_FAILED',
                "Gagal update status keluhan #{$complaint->id}",
                $e
            );

            return back()->with('error', 'Gagal mengupdate status keluhan');
        }
    }
}
