@php
    $layout = CarManagerHelper::viewPath('vendor-dashboard.layouts.master');
@endphp

@extends('plugins/car-manager::cars.form')

@section('content')
    @parent
@stop
