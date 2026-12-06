<?php

namespace App\Http\Controllers;

use App\Filament\Resources\TicketResource;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Services\TicketService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Aksi tiket di panel admin (balas + lampiran, ubah status, unduh lampiran).
 *
 * Sengaja pakai request biasa (form HTML + controller), BUKAN komponen upload / Livewire
 * Filament: upload lewat komponen Filament sering bermasalah. Route-nya didaftarkan lewat
 * AdminsPanelProvider::authenticatedRoutes(), jadi otomatis dilindungi middleware auth
 * panel yang sama dengan halaman Filament lainnya.
 */
class AdminTicketController extends Controller
{
    public function reply(Request $request, Ticket $ticket, TicketService $service)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(array_keys(Ticket::STATUSES))],
        ] + Ticket::attachmentRules(), [
            'body.required' => 'Isi balasan wajib diisi.',
            'body.max' => 'Pesan maksimal 5000 karakter.',
            'status.in' => 'Status tidak valid.',
        ] + Ticket::attachmentMessages());

        $service->addAdminReply(
            $ticket,
            (int) Filament::auth()->id(),
            $data['body'],
            $request->file('attachments', []),
            $data['status'] ?? null
        );

        return redirect()->to(TicketResource::getUrl('view', ['record' => $ticket]))
            ->with('success', 'Balasan terkirim ke user.');
    }

    public function status(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Ticket::STATUSES))],
        ], [
            'status.required' => 'Pilih status.',
            'status.in' => 'Status tidak valid.',
        ]);

        $ticket->update([
            'status' => $data['status'],
            'last_activity_at' => now(),
        ]);

        return redirect()->to(TicketResource::getUrl('view', ['record' => $ticket]))
            ->with('success', 'Status diubah menjadi ' . $ticket->fresh()->status_label . '.');
    }

    public function attachment(TicketAttachment $attachment, TicketService $service)
    {
        return $service->download($attachment);
    }
}