@extends('adminlte::page')

@section('title')
    @yield('page_title', 'Inicio') | Matrículas IESTP-ESPINAR
@stop

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <p class="text-muted small mb-1">{{ auth()->user()->role->label() }}</p>
            <h1 class="h3 mb-0">@yield('page_heading', 'Panel')</h1>
        </div>
        <div>@yield('page_actions')</div>
    </div>
@stop

@section('content')
    @include('partials.alerts')
    @yield('page_content')
@stop

@section('footer')
    <div class="d-flex justify-content-between flex-wrap gap-2">
        <span>Sistema de Gestión de Matrículas · IESTP-ESPINAR</span>
        <span class="text-muted">Laravel 12 · AdminLTE 4</span>
    </div>
@stop

@push('css')
    <style>
        .card { border-radius: .75rem; }
        .stat-icon { width: 3rem; height: 3rem; display: grid; place-items: center; border-radius: .8rem; }
        .table td, .table th { vertical-align: middle; }
    </style>
@endpush
