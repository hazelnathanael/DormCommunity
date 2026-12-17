<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ReportComment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
            $query->where('category',$request->category);
        }

        if ($request->filled('status')) {
            $query->where('status',$request->status);
        }

        if ($request->filled('search')) {
            $search =$request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $reports =$query->orderByRaw("CASE status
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
        $validated =$request->validate([
            'title'       => 'required|string|max:120',
            'category'    => 'required|in:water_dispenser,broken_lamp,dirty_toilet,broken_ac,damaged_chair,wifi_problem,overflowing_trash',
            'location'    => 'required|string|max:120',
            'description' => 'required|string|max:1000',
            'urgency'     => 'required|in:low,medium,high,critical',
            'image'       => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image_path'] =$request->file('image')->store('reports', 'public');
        }

        $validated['user_id'] = auth()->id();
        $report = Report::create($validated);

        $flashMessage = in_array($report->urgency, ['high', 'critical'])
            ? 'Urgent alert broadcasted to the DormCommunity board!'
            : 'Report submitted successfully!';

        return redirect()->route('dashboard')->with('status', $flashMessage);
    }

    public function update(Request $request, Report$report)
    {
        abort_if($report->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403, 'Only the post author or an admin can edit this report.');
        $validated =$request->validate([
            'title'       => 'required|string|max:120',
            'category'    => 'required|in:water_dispenser,broken_lamp,dirty_toilet,broken_ac,damaged_chair,wifi_problem,overflowing_trash',
            'location'    => 'required|string|max:120',
            'description' => 'required|string|max:1000',
            'urgency'     => 'required|in:low,medium,high,critical',
        ]);

        $report->update($validated);

        return back()->with('status', 'Your report has been updated.');
    }

    public function updateStatus(Request $request, Report$report)
    {
        abort_if($report->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403, 'Only the post author or an admin can update the status.');

        $validated =$request->validate([
            'status' => 'required|in:open,in_progress,resolved',
        ]);

        $report->update(['status' =>$validated['status']]);

        return back()->with('status', 'Issue status updated to ' . str_replace('_', ' ', $validated['status']) . '.');
    }

    public function destroy(Report $report)
    {
        abort_if($report->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403, 'Only the post author or an admin can delete this report.');

        if ($report->image_path) {
            Storage::disk('public')->delete($report->image_path);
        }

        $report->delete();

        return back()->with('status', 'Report deleted.');
    }

    public function toggleUpvote(Report $report)
    {
        $existing =$report->upvotes()->where('user_id', auth()->id())->first();

        if ($existing) {$existing->delete();
        } else {
            $report->upvotes()->create(['user_id' => auth()->id()]);

            if ($report->upvotes()->count() >= 5 && $report->urgency === 'medium') {$report->update(['urgency' => 'high']);
            }
        }

        if (request()->expectsJson()) {
            return response()->json([
                'upvoted' => ! $existing,
                'count'   => $report->upvotes()->count(),
                'urgency' => $report->urgency,
            ]);
        }

        return back();
    }

    public function storeComment(Request $request, Report$report)
    {
        $request->validate(['body' => 'required|string|max:500']);

        $report->comments()->create([
            'user_id' => auth()->id(),
            'body'    => $request->body,
        ]);

        return back();
    }

    public function updateComment(Request $request, ReportComment$comment)
    {
        abort_if($comment->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403, 'Only the comment author or an admin can edit this comment.');

        $validated =$request->validate(['body' => 'required|string|max:500']);

        $comment->update(['body' =>$validated['body']]);

        return back()->with('status', 'Comment updated.');
    }

    public function destroyComment(ReportComment $comment)
    {
        abort_if($comment->user_id !== auth()->id() && !auth()->user()->isAdmin(), 403, 'Only the comment author or an admin can delete this comment.');

        $comment->delete();

        return back()->with('status', 'Comment deleted.');
    }
}