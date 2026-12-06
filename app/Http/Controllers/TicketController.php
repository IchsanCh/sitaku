<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\DevWhatsappNotifier;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

/**
 * Tiket user -> developer (sisi user). Terpisah dari live chat WhatsApp pemohon/pegawai.
 *
 * - Semua query dibatasi ke tiket milik user yang login; tiket orang lain dijawab 404
 *   (bukan 403) supaya ID-nya gak bisa ditebak-tebak.
 * - Upload lampiran lewat form multipart biasa, divalidasi + disimpan di TicketService.
 * - Notifikasi WA ke developer dijalankan SETELAH response terkirim (terminating), jadi
 *   user gak nunggu Fonnte dan tiket tetap aman kalau notifikasinya gagal.
 */
class TicketController extends Controller
{
    private const CREATE_LIMIT = 5;     // tiket baru per jam per user
    private const REPLY_LIMIT = 30;     // balasan per jam per user

    public function index()
    {
        $user = $this->user();

        $tickets = Ticket::query()
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('user.tiket.index', ['tickets' => $tickets]);
    }

    public function create()
    {
        return view('user.tiket.create', [
            'categories' => Ticket::CATEGORIES,
            'priorities' => Ticket::PRIORITIES,
            'priorityHints' => Ticket::PRIORITY_HINTS,
            'defaultPriority' => Ticket::DEFAULT_PRIORITY,
        ]);
    }

    public function store(Request $request, TicketService $service)
    {
        $user = $this->user();

        $limitKey = "tiket-baru:{$user->id}";
        if (RateLimiter::tooManyAttempts($limitKey, self::CREATE_LIMIT)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($limitKey) / 60));

            return back()->withInput()->withErrors([
                'subject' => "Terlalu banyak tiket dalam satu jam. Coba lagi dalam {$minutes} menit.",
            ]);
        }

        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Ticket::CATEGORIES))],
            'priority' => ['nullable', Rule::in(array_keys(Ticket::PRIORITIES))],
            'subject' => ['required', 'string', 'min:5', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
        ] + Ticket::attachmentRules(), [
            'category.required' => 'Pilih kategori tiket.',
            'category.in' => 'Kategori tidak valid.',
            'priority.in' => 'Tingkat prioritas tidak valid.',
            'subject.required' => 'Judul wajib diisi.',
            'subject.min' => 'Judul minimal 5 karakter.',
            'subject.max' => 'Judul maksimal 150 karakter.',
            'body.required' => 'Jelaskan masalah Anda.',
            'body.min' => 'Jelaskan masalah Anda minimal 10 karakter.',
            'body.max' => 'Pesan maksimal 5000 karakter.',
        ] + Ticket::attachmentMessages());

        $ticket = $service->createTicket($user, $data, $request->file('attachments', []));

        RateLimiter::hit($limitKey, 3600);

        $ticketId = $ticket->id;
        app()->terminating(fn () => app(DevWhatsappNotifier::class)->notifyNewTicket($ticketId));

        return redirect()->route('tiket.show', $ticket)
            ->with('success', "Tiket {$ticket->number} terkirim. Kami akan membalas secepatnya.");
    }

    public function show(Ticket $ticket)
    {
        $this->authorizeTicket($ticket);

        $ticket->load('messages.attachments');

        return view('user.tiket.show', ['ticket' => $ticket]);
    }

    public function reply(Request $request, Ticket $ticket, TicketService $service)
    {
        $user = $this->user();
        $this->authorizeTicket($ticket);

        $limitKey = "tiket-balas:{$user->id}";
        if (RateLimiter::tooManyAttempts($limitKey, self::REPLY_LIMIT)) {
            return back()->withErrors(['body' => 'Terlalu banyak balasan dalam satu jam. Coba lagi nanti.']);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ] + Ticket::attachmentRules(), [
            'body.required' => 'Isi balasan wajib diisi.',
            'body.max' => 'Pesan maksimal 5000 karakter.',
        ] + Ticket::attachmentMessages());

        $wasDone = $ticket->status === Ticket::STATUS_DONE;

        $service->addUserReply($ticket, $user, $data['body'], $request->file('attachments', []));

        RateLimiter::hit($limitKey, 3600);

        $ticketId = $ticket->id;
        app()->terminating(fn () => app(DevWhatsappNotifier::class)->notifyUserReply($ticketId));

        return redirect()->route('tiket.show', $ticket)
            ->with('success', $wasDone ? 'Balasan terkirim. Tiket dibuka kembali.' : 'Balasan terkirim.');
    }

    public function attachment(TicketAttachment $attachment, TicketService $service)
    {
        $ticket = $attachment->message?->ticket;
        abort_unless($ticket && $ticket->user_id === $this->user()->id, 404);

        return $service->download($attachment);
    }

    private function user(): User
    {
        /** @var User */
        return Auth::guard('user')->user();
    }

    private function authorizeTicket(Ticket $ticket): void
    {
        abort_unless($ticket->user_id === $this->user()->id, 404);
    }
}