<?php

namespace App\Http\Controllers;

use App\Models\KhuTro;
use App\Models\KhuVuc;
use App\Models\PhongTro;
use App\Models\TienIch;
use App\Support\VietnameseHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $khuVucId = (int) $request->query('khu_vuc_id', 0);
        $priceMin = $request->query('price_min');
        $priceMax = $request->query('price_max');
        $areaMin = $request->query('area_min');
        $maxDistance = $request->query('max_distance');
        $selectedUtils = array_filter(array_map('intval', (array) $request->query('tien_ich', [])));
        $sort = (string) $request->query('sort', 'newest');

        $query = PhongTro::query()
            ->with(['motel.area', 'utilities', 'primaryImage'])
            ->join('khu_tro', 'phong_tro.khu_tro_id', '=', 'khu_tro.id')
            ->select('phong_tro.*')
            ->where('phong_tro.status', 'trong')
            ->where('phong_tro.is_approved', true)
            ->where('khu_tro.is_approved', true);

        if ($q !== '') {
            $norm = VietnameseHelper::normalizeSearch($q);
            $like = '%' . $norm . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('phong_tro.search_text', 'like', $like)
                    ->orWhere('khu_tro.search_text', 'like', $like);
            });
        }

        if ($khuVucId > 0) {
            $query->where('khu_tro.khu_vuc_id', $khuVucId);
        }

        if ($priceMin !== null && $priceMin !== '' && is_numeric($priceMin)) {
            $query->where('phong_tro.price', '>=', (int) $priceMin);
        }

        if ($priceMax !== null && $priceMax !== '' && is_numeric($priceMax)) {
            $query->where('phong_tro.price', '<=', (int) $priceMax);
        }

        if ($areaMin !== null && $areaMin !== '' && is_numeric($areaMin)) {
            $query->where('phong_tro.area', '>=', (float) $areaMin);
        }

        if ($maxDistance !== null && $maxDistance !== '' && is_numeric($maxDistance)) {
            $query->where('khu_tro.distance_to_school_km', '<=', (float) $maxDistance);
        }

        foreach ($selectedUtils as $utilId) {
            $query->whereHas('utilities', fn ($uq) => $uq->where('tien_ich.id', $utilId));
        }

        match ($sort) {
            'price_asc' => $query->orderBy('phong_tro.price', 'asc')->orderByDesc('phong_tro.id'),
            'price_desc' => $query->orderBy('phong_tro.price', 'desc')->orderByDesc('phong_tro.id'),
            'area_desc' => $query->orderBy('phong_tro.area', 'desc')->orderByDesc('phong_tro.id'),
            'distance_asc' => $query->orderBy('khu_tro.distance_to_school_km', 'asc')->orderBy('phong_tro.price', 'asc'),
            default => $query->orderByDesc('phong_tro.id'),
        };

        $rooms = $query->paginate(9)->withQueryString();

        $areas = KhuVuc::orderBy('name')->get();
        $utilities = TienIch::orderBy('name')->get();

        $stats = [
            'total_motels' => KhuTro::where('is_approved', true)->count(),
            'vacant_rooms' => PhongTro::where('status', 'trong')->where('is_approved', true)->count(),
            'min_price' => (int) (PhongTro::where('status', 'trong')->where('is_approved', true)->min('price') ?? 0),
        ];

        $mapMotels = KhuTro::with(['area'])
            ->where('is_approved', true)
            ->withCount(['rooms as vacant_count' => fn ($rq) => $rq->where('status', 'trong')->where('is_approved', true)])
            ->withMin(['rooms as min_room_price' => fn ($rq) => $rq->where('status', 'trong')->where('is_approved', true)], 'price')
            ->get()
            ->filter(fn ($m) => $m->vacant_count > 0)
            ->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'address' => $m->address . ', ' . ($m->area->name ?? ''),
                'lat' => (float) $m->latitude,
                'lng' => (float) $m->longitude,
                'distance' => (float) $m->distance_to_school_km,
                'vacant' => (int) $m->vacant_count,
                'min_price' => VietnameseHelper::money((int) $m->min_room_price),
                'url' => route('home', ['q' => $m->name]),
            ])->values();

        return view('home.index', compact(
            'rooms',
            'areas',
            'utilities',
            'stats',
            'mapMotels',
            'q',
            'khuVucId',
            'priceMin',
            'priceMax',
            'areaMin',
            'maxDistance',
            'selectedUtils',
            'sort'
        ));
    }

    public function show(int $id)
    {
        $room = PhongTro::with([
            'motel.area',
            'motel.landlord',
            'motel.manager',
            'motel.reviews.student',
            'utilities',
            'images',
        ])->findOrFail($id);

        $user = Auth::user();
        $canViewUnapproved = $user && ($user->role === 'admin' || $room->motel->isAccessibleBy($user));
        if ((!$room->is_approved || !$room->motel->is_approved) && !$canViewUnapproved) {
            abort(404);
        }

        $avgRating = $room->motel->reviews->avg('rating');

        return view('rooms.show', compact('room', 'avgRating'));
    }
}
