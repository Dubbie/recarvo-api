<?php

namespace App\Http\Controllers;

use App\Http\Resources\ListingResource;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserListingController extends Controller
{
    /**
     * Display a listing of the authenticated user's resources.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $query = Listing::where('user_id', $user->id)
            ->with([ // Eager load common relationships
                'brand:id,name,slug',
                'carModel:id,name,slug,brand_id',
                'images' => fn($q) => $q->orderBy('order')->orderBy('is_primary', 'desc'),
            ])
            ->orderBy('created_at', 'desc'); // Default sort

        // Allow filtering by status for user's own listings
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        } else {
            // Default to not showing 'sold' or 'expired' unless explicitly requested
            $query->whereNotIn('status', ['sold', 'expired']);
        }

        // Add other relevant sorts or filters if needed for "my listings" page

        $listings = $query->paginate($request->input('per_page', 10));

        return ListingResource::collection($listings)->response();
    }

    public function markAsSold(Request $request, Listing $listing): JsonResponse
    {
        if ($listing->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($listing->status === 'sold') {
            return response()->json(['message' => 'Listing is already marked as sold.'], 400);
        }

        $listing->update(['status' => 'sold']);
        return (new ListingResource($listing->refresh()))->response();
    }
}
