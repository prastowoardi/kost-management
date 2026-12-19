<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\LogHelper;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\PushNotificationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminComplaintController extends Controller
{
    public function __construct(
        private PushNotificationService $pushNotification,
    ) {}

    public function index()
    {
        $complaints = Complaint::with(['tenant.user', 'room', 'images'])->latest()->get();

        return response()->json(['success' => true, 'data' => $complaints]);
    }

    public function show($id)
    {
        $complaint = Complaint::with(['tenant', 'room', 'images'])->where(is_numeric($id) ? 'id' : 'uuid', $id)->first();

        if (! $complaint) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        return response()->json(['success' => true, 'data' => $complaint]);
    }

    public function updateStatus(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required|in:open,in_progress,resolved,closed',
                'response' => 'nullable|string',
            ]);

            $complaint = Complaint::where(is_numeric($id) ? 'id' : 'uuid', $id)->firstOrFail();
            $before = $complaint->toArray();
            $updateData = [
                'status' => $request->status,
                'resolved_date' => $request->status === 'resolved' ? now() : null,
            ];
            if ($request->has('response')) {
                $updateData['response'] = $request->response;
            }
            $complaint->update($updateData);
            $after = $complaint->fresh()->toArray();

            LogHelper::log('UPDATE_COMPLAINT_STATUS', "Mengubah status laporan #{$complaint->id}: {$complaint->title}", $complaint, [
                'before' => $before,
                'after' => $after,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Laporan berhasil diperbarui',
                'data' => $complaint,
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan'], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Data tidak valid',
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            LogHelper::logError(
                'UPDATE_COMPLAINT_STATUS_FAILED',
                "Gagal update status laporan #{$id}",
                $e
            );

            return response()->json(['success' => false, 'message' => 'Gagal memperbarui laporan'], 500);
        }
    }

    public function respond(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required|in:open,in_progress,resolved,closed',
                'response' => 'nullable|string',
            ]);

            $complaint = Complaint::with('tenant.user')->where(is_numeric($id) ? 'id' : 'uuid', $id)->firstOrFail();
            $before = $complaint->toArray();
            $updateData = [
                'status' => $request->status,
                'resolved_date' => $request->status === 'resolved' ? now() : null,
            ];
            if ($request->has('response')) {
                $updateData['response'] = $request->response;
            }
            $complaint->update($updateData);
            $after = $complaint->fresh()->toArray();

            LogHelper::log('RESPOND_COMPLAINT', "Merespon laporan #{$complaint->id}: {$complaint->title}", $complaint, [
                'before' => $before,
                'after' => $after,
            ]);

            $user = $complaint->tenant?->user;

            if ($user && $user->expo_push_token) {
                $this->pushNotification->sendComplaintUpdate(
                    $user->expo_push_token,
                    $complaint->title,
                    $request->status,
                    $complaint->response,
                    $complaint->id
                );
            }

            return response()->json(['message' => 'Status berhasil diperbarui']);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Data tidak valid',
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            LogHelper::logError(
                'RESPOND_COMPLAINT_FAILED',
                "Gagal respon laporan #{$id}",
                $e
            );

            return response()->json(['message' => 'Gagal memperbarui status'], 500);
        }
    }
}
