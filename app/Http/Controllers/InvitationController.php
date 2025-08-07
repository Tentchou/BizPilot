<?php

namespace App\Http\Controllers;

use App\Http\Requests\InviteUserRequest;
use App\Jobs\SendInvitationEmail;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    public function invite(InviteUserRequest $request, Company $company)
    {
        $token = Str::random(40);
        $invitation = Invitation::create([
            'company_id' => $company->id,
            'role_id' => $request->role_id,
            'email' => $request->email,
            'token' => $token,
            'expires_at' => now()->addDays(7),
            'invited_by' => Auth::id(),
        ]);

        SendInvitationEmail::dispatch($invitation);

        return response()->json([
            'message' => 'Invitation envoyée avec succès',
            'data' => $invitation,
        ], 201);
    }

    public function accept(Request $request, $token)
    {
        $invitation = Invitation::where('token', $token)
            ->where('expires_at', '>', now())
            ->whereNull('accepted_at')
            ->firstOrFail();

        $user = Auth::user();
        if (!$user || $user->email !== $invitation->email) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à accepter cette invitation',
            ], 403);
        }

        DB::transaction(function () use ($invitation, $user) {
            $user->companies()->attach($invitation->company_id, ['role_id' => $invitation->role_id]);
            $invitation->update([
                'accepted_at' => now(),
                'accepted_by' => $user->id,
            ]);
        });

        return response()->json([
            'message' => 'Invitation acceptée avec succès',
        ]);
    }

    public function index(Request $request, Company $company)
    {
        if (!Auth::user()->hasPermission('view_invitations', $company->id)) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir les invitations',
            ], 403);
        }

        $invitations = $company->invitations()->with(['role', 'invitedBy'])->get();
        return response()->json([
            'message' => 'Liste des invitations récupérée avec succès',
            'data' => $invitations,
        ]);
    }

    public function destroy(Request $request, Company $company, Invitation $invitation)
    {
        if (!Auth::user()->hasPermission('manage_invitations', $company->id)) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à supprimer cette invitation',
            ], 403);
        }

        $invitation->delete();
        return response()->json([
            'message' => 'Invitation supprimée avec succès',
        ], 204);
    }
}
