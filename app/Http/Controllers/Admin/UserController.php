<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Display a paginated list of all registered users.
     */
    public function index(Request $request)
    {
        $query = User::query()
            ->withCount('orders')
            ->withSum([
                'orders as total_spent' => fn ($q) => $q->whereIn('status', ['processing', 'shipped', 'delivered']),
            ], 'total_price')
            ->orderByDesc('created_at');

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('province', 'like', "%{$search}%");
            });
        }

        if ($request->input('role') === 'admin') {
            $query->where('is_admin', true);
        } elseif ($request->input('role') === 'customer') {
            $query->where(function ($q) {
                $q->where('is_admin', false)->orWhereNull('is_admin');
            });
        }

        if ($request->input('verified') === 'verified') {
            $query->whereNotNull('email_verified_at');
        } elseif ($request->input('verified') === 'unverified') {
            $query->whereNull('email_verified_at');
        }

        $users = $query->paginate(20)->withQueryString();

        $summary = [
            'total_users' => User::count(),
            'verified_users' => User::whereNotNull('email_verified_at')->count(),
            'customers_with_orders' => User::has('orders')->count(),
            'admin_users' => User::where('is_admin', true)->count(),
        ];

        return view('admin.users.index', compact('users', 'summary'));
    }

    /**
     * Display detailed information and order history for a single user.
     */
    public function show(User $user)
    {
        $orders = $user->orders()
            ->with(['payment', 'shipping'])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->paginate(10);

        $paidStatuses = ['processing', 'shipped', 'delivered'];

        $userStats = [
            'total_orders' => $user->orders()->count(),
            'paid_orders' => $user->orders()->whereIn('status', $paidStatuses)->count(),
            'total_spent' => (int) $user->orders()->whereIn('status', $paidStatuses)->sum('total_price'),
        ];

        return view('admin.users.show', compact('user', 'orders', 'userStats'));
    }
}
