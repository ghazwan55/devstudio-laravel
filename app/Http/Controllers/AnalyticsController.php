<?php

namespace App\Http\Controllers;

use App\Models\SiteVisit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function track(Request $request): JsonResponse
    {
        $path = is_string($request->input('path')) ? trim($request->input('path')) : '/';
        $path = '/'.ltrim(parse_url($path, PHP_URL_PATH) ?: '/', '/');
        if (strlen($path) > 500) {
            $path = substr($path, 0, 500);
        }

        // Never track admin surfaces even if called by mistake.
        if (str_starts_with($path, '/admin')) {
            return response()->json(['success' => true, 'tracked' => false]);
        }

        $visitorKey = is_string($request->input('visitorKey'))
            ? trim($request->input('visitorKey'))
            : '';
        if ($visitorKey !== '' && strlen($visitorKey) > 64) {
            $visitorKey = substr($visitorKey, 0, 64);
        }

        $referrer = is_string($request->input('referrer'))
            ? trim($request->input('referrer'))
            : '';
        if (strlen($referrer) > 1000) {
            $referrer = substr($referrer, 0, 1000);
        }

        $userAgent = substr((string) $request->userAgent(), 0, 500);
        $ip = (string) $request->ip();
        $ipHash = $ip !== ''
            ? hash('sha256', $ip.'|'.(string) config('app.key'))
            : null;

        // Light dedupe: same visitor + path within 30 minutes counts once.
        $recentExists = false;
        if ($visitorKey !== '') {
            $recentExists = SiteVisit::query()
                ->where('visitor_key', $visitorKey)
                ->where('path', $path)
                ->where('created_at', '>=', now()->subMinutes(30))
                ->exists();
        }

        if (! $recentExists) {
            SiteVisit::query()->create([
                'path' => $path,
                'visitor_key' => $visitorKey !== '' ? $visitorKey : null,
                'ip_hash' => $ipHash,
                'referrer' => $referrer !== '' ? $referrer : null,
                'user_agent' => $userAgent !== '' ? $userAgent : null,
                'created_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'tracked' => ! $recentExists,
        ]);
    }

    public function summary(): JsonResponse
    {
        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();
        $weekStart = $now->copy()->subDays(6)->startOfDay();
        $monthStart = $now->copy()->subDays(29)->startOfDay();

        return response()->json([
            'success' => true,
            'data' => [
                'pageViews' => [
                    'today' => $this->pageViewsSince($todayStart),
                    'last7Days' => $this->pageViewsSince($weekStart),
                    'last30Days' => $this->pageViewsSince($monthStart),
                    'allTime' => SiteVisit::query()->count(),
                ],
                'uniqueVisitors' => [
                    'today' => $this->uniqueVisitorsSince($todayStart),
                    'last7Days' => $this->uniqueVisitorsSince($weekStart),
                    'last30Days' => $this->uniqueVisitorsSince($monthStart),
                    'allTime' => $this->uniqueVisitorsSince(Carbon::createFromTimestamp(0)),
                ],
                'topPaths' => SiteVisit::query()
                    ->select('path', DB::raw('COUNT(*) as views'))
                    ->where('created_at', '>=', $weekStart)
                    ->groupBy('path')
                    ->orderByDesc('views')
                    ->limit(5)
                    ->get()
                    ->map(fn ($row) => [
                        'path' => $row->path,
                        'views' => (int) $row->views,
                    ])
                    ->values(),
            ],
        ]);
    }

    private function pageViewsSince(Carbon $since): int
    {
        return SiteVisit::query()->where('created_at', '>=', $since)->count();
    }

    private function uniqueVisitorsSince(Carbon $since): int
    {
        return (int) SiteVisit::query()
            ->where('created_at', '>=', $since)
            ->whereNotNull('visitor_key')
            ->count(DB::raw('DISTINCT visitor_key'));
    }
}
