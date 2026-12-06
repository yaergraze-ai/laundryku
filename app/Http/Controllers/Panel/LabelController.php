<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Order;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    use ScopesPanelOutlet;

    public function show(Request $request, Order $order)
    {
        $this->authorizeOrderOutlet($request, $order->outlet_id);
        $order->load(['outlet', 'items']);

        $last4 = substr(preg_replace('/\D/', '', $order->customer_phone), -4);
        $trackUrl = route('public.track', [
            'tiket' => $order->ticket_code,
            'telepon4' => $last4,
        ]);

        $renderer = new ImageRenderer(new RendererStyle(160, 1), new SvgImageBackEnd());
        $qrSvg = (new Writer($renderer))->writeString($trackUrl);

        return view('panel.staff.label-qr', compact('order', 'qrSvg'));
    }
}
