<?php

namespace App\Http\Controllers;

use App\Services\Reports;
use App\Support\Month;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Reports $reports): View
    {
        $user = $request->user();
        $month = Month::from($request->query('mes'));

        return view('dashboard', [
            'month' => $month,
            'summary' => $reports->summary($user, $month),
            'flow' => $reports->monthlyFlow($user, $month),
            'categories' => $reports->expensesByCategory($user, $month),
            'budgets' => $reports->budgets($user, $month),
            'accounts' => $reports->balances($user),
            'upcoming' => $user->transactions()->with('account')->whereNull('paid_at')->orderBy('due_date')->limit(5)->get(),
        ]);
    }
}
