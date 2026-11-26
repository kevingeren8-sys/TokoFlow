<?php

namespace App\Http\Controllers;

use App\Services\ReminderService;
use Illuminate\View\View;

class ReminderController extends Controller
{
    public function index(ReminderService $reminderService): View
    {
        return view('reminders.index', [
            'payables' => $reminderService->duePayables(),
            'receivables' => $reminderService->dueReceivables(),
            'lowStockProducts' => $reminderService->lowStockProducts(),
        ]);
    }
}
