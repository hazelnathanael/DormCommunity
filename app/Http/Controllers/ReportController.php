<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ReportComment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $stats = [
            'total'       => Report::count(),
            'comments'    => ReportComment::count(),
            'members'     => User::count(),
            'urgent'      => Report::whereIn('urgency', ['critical', 'high'])->where('status', '!=', 'resolved')->count(),
            'in_progress' => Report::where('status', 'in_progress')->count(),
            'resolved'    => Report::where('status', 'resolved')->count(),
        ];

        $recentMembers = User::latest()->take(5)->get();

        $query = Report::with(['user', 'comments.user'])->withCount('upvotes');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $needle = mb_strtolower($request->search);
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(title) LIKE ?', ["%{$needle}%"])
                  ->orWhereRaw('LOWER(location) LIKE ?', ["%{$needle}%"])
                  ->orWhereRaw('LOWER(description) LIKE ?', ["%{$needle}%"]);
            });
        }

        $reports = $query->orderByRaw("CASE status
                            WHEN 'open' THEN 1
                            WHEN 'in_progress' THEN 2
                            WHEN 'resolved' THEN 3
                            ELSE 4
                        END")
                         ->orderByRaw("CASE urgency
                            WHEN 'critical' THEN 1
                            WHEN 'high' THEN 2
                            WHEN 'medium' THEN 3
                            WHEN 'low' THEN 4
                            ELSE 5
                        END")
                         ->latest()
                         ->get();

        $urgentAlerts = Report::whereIn('urgency', ['critical', 'high'])
                              ->where('status', '!=', 'resolved')
                              ->latest()
                              ->take(3)
                              ->get();

        return view('dashboard', compact('reports', 'urgentAlerts', 'stats', 'recentMembers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:120',
            'category'    => 'required|in:water_dispenser,broken_lamp,dirty_toilet,broken_ac,damaged_chair,wifi_problem,overflowing_trash',
            'location'    => 'required|string|max:120',
            'description' => 'required|string|max:1000',
            'urgency'     => 'required|in:low,medium,high,critical',
            'image'       => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $supabaseUrl = config('services.supabase.url');
            $secretKey   = config('services.supabase.secret_key');
            $bucket      = config('services.supabase.bucket');

            if ($supabaseUrl === '' || empty($secretKey)) {
                return back()->withErrors([
                    'image' => 'Supabase Storage is not configured in .env yet (missing SUPABASE_URL or SUPABASE_SECRET_KEY).',
                ])->withInput();
            }

            $file         = $request->file('image');
            $ext          = $file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg';
            $filename     = Str::uuid()->toString() . '.' . $ext;
            $fileContents = file_get_contents($file->getRealPath());

            if ($fileContents === false) {
                return back()->withErrors([
                    'image' => 'Could not read the uploaded image file.',
                ])->withInput();
            }

            $headers = $this->supabaseHeaders($secretKey);

            try {
                $response = Http::withHeaders($headers)
                    ->timeout(20)
                    ->withBody($fileContents, $file->getMimeType() ?: 'application/octet-stream')
                    ->post("{$supabaseUrl}/storage/v1/object/{$bucket}/{$filename}");
            } catch (\Throwable $e) {
                return back()->withErrors([
                    'image' => 'Could not reach Supabase Storage: ' . $e->getMessage(),
                ])->withInput();
            }

            if ($response->failed()) {
                return back()->withErrors([
                    'image' => 'Photo upload failed (HTTP ' . $response->status() . '): ' . ($response->json('message') ?? 'check SUPABASE_URL, SUPABASE_SECRET_KEY, and bucket name.'),
                ])->withInput();
            }

            $validated['image_path'] = "{$supabaseUrl}/storage/v1/object/public/{$bucket}/{$filename}";
        }

        $validated['user_id'] = auth()->id();
        $report = Report::create($validated);

        $flashMessage = in_array($report->urgency, ['high', 'critical'])
            ? 'Urgent alert broadcasted to the DormCommunity board!'
            : 'Report submitted successfully!';

        return redirect()->route('dashboard')->with('status', $flashMessage);
    }

    public function update(Request $request, Report $report)
    {
        abort_if($report->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403, 'Only the post author or an admin can edit this report.');

        $validated = $request->validate([
            'title'       => 'required|string|max:120',
            'category'    => 'required|in:water_dispenser,broken_lamp,dirty_toilet,broken_ac,damaged_chair,wifi_problem,overflowing_trash',
            'location'    => 'required|string|max:120',
            'description' => 'required|string|max:1000',
            'urgency'     => 'required|in:low,medium,high,critical',
        ]);

        $report->update($validated);

        return back()->with('status', 'Your report has been updated.');
    }

    public function updateStatus(Request $request, Report $report)
    {
        abort_if($report->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403, 'Only the post author or an admin can update the status.');

        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,resolved',
        ]);

        $report->update(['status' => $validated['status']]);

        return back()->with('status', 'Issue status updated to ' . str_replace('_', ' ', $validated['status']) . '.');
    }

    public function destroy(Report $report)
    {
        abort_if($report->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403, 'Only the post author or an admin can delete this report.');

        if ($report->image_path) {
            if (str_starts_with($report->image_path, 'http')) {
                $supabaseUrl = config('services.supabase.url');
                $secretKey   = config('services.supabase.secret_key');
                $bucket      = config('services.supabase.bucket');
                $prefix      = "{$supabaseUrl}/storage/v1/object/public/{$bucket}/";

                if ($supabaseUrl !== '' && !empty($secretKey) && str_starts_with($report->image_path, $prefix)) {
                    $objectPath = rawurldecode(substr($report->image_path, strlen($prefix)));
                    try {
                        Http::withHeaders($this->supabaseHeaders($secretKey))
                            ->timeout(10)
                            ->withBody(json_encode(['prefixes' => [$objectPath]]), 'application/json')
                            ->delete("{$supabaseUrl}/storage/v1/object/{$bucket}");
                    } catch (\Throwable) {
                        // Continue deleting report row even if remote file was already removed.
                    }
                }
            } else {
                Storage::disk('public')->delete($report->image_path);
            }
        }

        $report->delete();

        return back()->with('status', 'Report deleted.');
    }

    public function toggleUpvote(Report $report)
    {
        $existing = $report->upvotes()->where('user_id', auth()->id())->first();

        if ($existing) {
            $existing->delete();
        } else {
            $report->upvotes()->create(['user_id' => auth()->id()]);

            if ($report->upvotes()->count() >= 5 && $report->urgency === 'medium') {
                $report->update(['urgency' => 'high']);
            }
        }

        if (request()->expectsJson()) {
            return response()->json([
                'upvoted' => !$existing,
                'count'   => $report->upvotes()->count(),
                'urgency' => $report->urgency,
            ]);
        }

        return back();
    }

    public function storeComment(Request $request, Report $report)
    {
        $request->validate(['body' => 'required|string|max:500']);

        $report->comments()->create([
            'user_id' => auth()->id(),
            'body'    => $request->body,
        ]);

        return back();
    }

    public function updateComment(Request $request, ReportComment $comment)
    {
        abort_if($comment->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403, 'Only the comment author or an admin can edit this comment.');

        $validated = $request->validate(['body' => 'required|string|max:500']);

        $comment->update(['body' => $validated['body']]);

        return back()->with('status', 'Comment updated.');
    }

    public function destroyComment(ReportComment $comment)
    {
        abort_if($comment->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403, 'Only the comment author or an admin can delete this comment.');

        $comment->delete();

        return back()->with('status', 'Comment deleted.');
    }

    public function media(string $path)
    {
        abort_if(str_contains($path, '..') || !str_starts_with($path, 'reports/'), 403);
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }

    private function supabaseHeaders(string $secretKey): array
    {
        $headers = ['apikey' => $secretKey];

        // Legacy JWT service_role keys also use Authorization: Bearer; sb_secret_* keys use apikey.
        if (!str_starts_with($secretKey, 'sb_')) {
            $headers['Authorization'] = 'Bearer ' . $secretKey;
        }

        return $headers;
    }
}