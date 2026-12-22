<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ExchangeRateService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    private const BUSINESS = [
        'business_name',
        'business_id',
        'business_phone',
        'business_address',
        'business_ticket_note',
    ];

    public function index(ExchangeRateService $exchange)
    {
        $business = [];

        foreach (self::BUSINESS as $key) {
            $business[$key] = Setting::get($key, '');
        }

        return view('ajustes.index', [
            'business' => $business,
            'rate'     => $exchange->current(),
        ]);
    }

    public function business(Request $request)
    {
        $data = $request->validateWithBag('business', [
            'business_name'        => ['required', 'string', 'max:80'],
            'business_id'          => ['nullable', 'string', 'max:30'],
            'business_phone'       => ['nullable', 'string', 'max:30'],
            'business_address'     => ['nullable', 'string', 'max:200'],
            'business_ticket_note' => ['nullable', 'string', 'max:150'],
        ], [
            'business_name.required' => 'Escribe el nombre del negocio.',
            'max' => 'El texto es demasiado largo (máximo :max caracteres).',
        ]);

        foreach (self::BUSINESS as $key) {
            Setting::set($key, $data[$key] ?? '');
        }

        return back()->with('ok', 'Datos del negocio guardados.');
    }

    public function rate(Request $request, ExchangeRateService $exchange)
    {
        $data = $request->validateWithBag('rate', [
            'rate' => ['required', 'numeric', 'between:100,2000'],
        ], [
            'rate.required' => 'Escribe el tipo de cambio.',
            'rate.numeric'  => 'El tipo de cambio debe ser un número.',
            'rate.between'  => 'El tipo de cambio debe estar entre ₡100 y ₡2000.',
        ]);

        $exchange->save((float) $data['rate'], now()->toDateString(), 'manual', $request->user()->name);

        return back()->with('ok', 'Tipo de cambio guardado.');
    }

    public function sync(Request $request, ExchangeRateService $exchange)
    {
        $result = $exchange->fetch();

        if ($result === null) {
            return back()->with('error', 'No se pudo consultar Hacienda. Se mantiene el valor anterior.');
        }

        $exchange->save($result['rate'], $result['date'], 'hacienda', $request->user()->name);

        return back()->with('ok', 'Tipo de cambio actualizado desde Hacienda.');
    }
}