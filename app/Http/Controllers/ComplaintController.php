<?php

namespace App\Http\Controllers;

use App\Notifications\ComplaintStatusChanged;
use App\Notifications\ComplaintSubmitted;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $complaints = Complaint::with(['user', 'attachments']) #To show the complaint in order with the latest first and with the name of the user
            ->visibleTo($request->user())
            ->latest()
            ->get();

        return view('complaints.index', compact('complaints')); # return the complaints view 
    }

    public function create()
    {
        return view('complaints.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'media' => ['nullable', 'array', 'max:5'],
            'media.*' => [
                'file',
                'mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime',
                'max:20480', // 20 MB per file
            ],
        ]);

        $complaint = DB::transaction(function () use ($request, $validated) {
            $complaint = $request->user()->complaints()
                ->create(Arr::only($validated, ['title', 'description']));

            foreach ($request->file('media', []) as $file) {
                $complaint->attachments()->create([
                    'path' => $file->store("complaints/{$complaint->id}", 'local'),
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }

            return $complaint;
        });

        // Tell every HOA Admin (except the person who filed it) after the data is saved
        $admins = User::whereHas('role', fn ($q) => $q->where('name', 'HOA Admin'))
            ->where('id', '!=', $request->user()->id)
            ->get();
        Notification::send($admins, new ComplaintSubmitted($complaint));

        return redirect()->route('complaints.index')
            ->with('success', 'Complaint submitted.');
    }

    public function show(Request $request, Complaint $complaint)
    {
        $user = $request->user();

        if ($user->role->name !== 'HOA Admin' && $complaint->user_id !== $user->id) {
            abort(403);
        }

        $complaint->load(['user', 'attachments']);

        return view('complaints.show', compact('complaint'));
    }

    public function updateStatus(Request $request, Complaint $complaint)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Complaint::STATUSES)], #Pinapayagan lamang ang valid complaint statuses.
        ]);

        $complaint->status = $validated['status'];
        $statusChanged = $complaint->isDirty('status'); #Chine-check kung nagbago ang attribute kumpara sa original value na nakuha mula sa database
        $complaint->save();

        // Tell the resident who filed it (not when staff changes their own complaint)
        if ($statusChanged && $complaint->user_id !== $request->user()->id) { #1. Dapat may actual status change. 2.Hindi dapat ang nag-update ang mismong complaint owner
            $complaint->user->notify(new ComplaintStatusChanged($complaint)); #Nagpapadala ng notification sa complaint owner gamit ang Laravel Notifications system.
        }

        return redirect()->route('complaints.show', $complaint)
            ->with('success', 'Status updated.');
    }
}