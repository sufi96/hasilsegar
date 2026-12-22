<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Complaint;
use App\Models\Crop;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\FarmMatcher;
use App\Support\DeliveryCalendar;
use App\Support\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PageController extends Controller
{
    public function home(DeliveryCalendar $calendar, FarmMatcher $matcher): View
    {
        $delivery = $calendar->nextOpenDelivery();

        return view('home', ['delivery' => $delivery, 'cutoff' => $calendar->cutoffFor($delivery), 'prices' => Crop::orderBy('name')->get()->map(fn ($crop) => $matcher->candidates($crop->id, $delivery)->first())->filter()]);
    }

    /** Opens a page from the role's menu. */
    public function show(Request $request, string $page = ''): View
    {
        $item = Menu::for($request->user()->role)[$page] ?? abort(404);

        return view('page', ['item' => $item]);
    }

    /** Public: anyone who scans a crate sees where it came from, but not the buyer or the price. */
    public function trace(string $code, DeliveryCalendar $calendar): View
    {
        $item = OrderItem::with('farm', 'crop', 'scans', 'order')->where('code', preg_replace('/[^A-Z0-9]/', '', strtoupper($code)))->firstOrFail();
        $harvest = $calendar->harvestDay($item->order->delivery_date);
        $records = $item->farm->records()->where('crop_id', $item->crop_id)->whereDate('date', '<=', $harvest->toDateString())->orderByDesc('date');

        return view('trace', ['item' => $item, 'harvest' => $harvest,
            'planted' => (clone $records)->where('type', 'tanam')->first(), 'sprayed' => (clone $records)->where('type', 'racun')->first()]);
    }

    public function invoice(Request $request, Order $order): View
    {
        abort_unless($order->buyer_id === $request->user()->buyer->id && $order->invoice_no, 404);

        return view('buyer.invoice', ['order' => $order->load('buyer', 'crates.crop', 'crates.farm', 'payments')]);
    }

    public function photo(Request $request, Complaint $complaint): Response
    {
        $user = $request->user();
        abort_unless($user->role === Role::Admin || ($user->buyer && $user->buyer->id === $complaint->item->order->buyer_id), 404);
        abort_unless($complaint->photo_path && Storage::exists($complaint->photo_path), 404);

        return Storage::response($complaint->photo_path);
    }
}
