<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationUtilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $notifications = NotificationUtilisateur::where('idUtilisateurDestinataire', $user->idUtilisateur)
            ->orderByDesc('idNotificationUser')
            ->limit(50)
            ->get();

        $unreadCount = NotificationUtilisateur::where('idUtilisateurDestinataire', $user->idUtilisateur)
            ->where('estLue', false)
            ->count();

        return response()->json([
            'notifications' => $notifications->map(fn (NotificationUtilisateur $n) => [
                'idNotificationUser' => $n->idNotificationUser,
                'typeNotification' => $n->typeNotification,
                'titre' => $n->titre,
                'message' => $n->message,
                'donneesJson' => $n->donneesJson,
                'estLue' => (bool) $n->estLue,
                'dateCreation' => $n->dateCreation?->toISOString(),
                'dateLecture' => $n->dateLecture?->toISOString(),
            ]),
            'unreadCount' => $unreadCount,
        ], 200);
    }

    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $notification = NotificationUtilisateur::where('idNotificationUser', $id)
            ->where('idUtilisateurDestinataire', $request->user()->idUtilisateur)
            ->firstOrFail();

        if (! $notification->estLue) {
            $notification->update([
                'estLue' => true,
                'dateLecture' => now(),
            ]);
        }

        return response()->json([
            'message' => 'Notification marquée comme lue.',
        ], 200);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        NotificationUtilisateur::where('idUtilisateurDestinataire', $request->user()->idUtilisateur)
            ->where('estLue', false)
            ->update([
                'estLue' => true,
                'dateLecture' => now(),
            ]);

        return response()->json([
            'message' => 'Toutes les notifications ont été marquées comme lues.',
        ], 200);
    }
}
