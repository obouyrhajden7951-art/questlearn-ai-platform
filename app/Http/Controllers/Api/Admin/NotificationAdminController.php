<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDecisionRequest;
use App\Http\Resources\Admin\NotificationAdminResource;
use App\Http\Resources\Admin\DecisionAdminResource;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationAdminController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Liste paginée des alertes administratives.
     */
    public function index(Request $request): JsonResponse
    {
        $notifications = $this->notificationService->getNotifications($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Notifications administratives récupérées avec succès.',
            'data' => NotificationAdminResource::collection($notifications)->response()->getData(true),
        ]);
    }

    /**
     * Consulter le détail d'une notification.
     */
    public function show(int $id): JsonResponse
    {
        $notification = $this->notificationService->getNotification($id);

        return response()->json([
            'success' => true,
            'message' => 'Notification récupérée avec succès.',
            'data' => new NotificationAdminResource($notification),
        ]);
    }

    /**
     * Marquer une notification comme lue.
     */
    public function markAsRead(int $id): JsonResponse
    {
        $notification = $this->notificationService->marquerCommeLue($id);

        return response()->json([
            'success' => true,
            'message' => 'Notification marquée comme lue.',
            'data' => new NotificationAdminResource($notification),
        ]);
    }

    /**
     * Prendre une décision administrative pour débloquer un étudiant ou lui autoriser une nouvelle tentative.
     */
    public function storeDecision(StoreDecisionRequest $request): JsonResponse
    {
        $decision = $this->notificationService->prendreDecision(
            $request->user(),
            (int) $request->input('idNotification'),
            $request->input('typeDecision'),
            $request->input('justification')
        );

        return response()->json([
            'success' => true,
            'message' => 'Décision administrative enregistrée avec succès.',
            'data' => new DecisionAdminResource($decision),
        ], 201);
    }
}
