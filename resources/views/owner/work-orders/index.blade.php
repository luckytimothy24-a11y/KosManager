@extends('layouts.app')
@section('content')
@php
    $workOrderPrefix = \App\Models\WorkOrder::routePrefixFor(auth()->user());
@endphp
<div class="container mx-auto p-4">
    <h1 class="text-xl font-bold mb-4">Work Orders</h1>
    @if(session('success'))<div class="mb-4 text-green-600">{{ session('success') }}</div>@endif
    @if(isset($orders))
        <ul>
        @foreach($orders as $order)
            <li><a href="{{ route($workOrderPrefix.'.work-orders.show', $order) }}">{{ $order->category }} - {{ $order->status }}</a>
                @if($order->due_at)
                    <span class="text-xs text-gray-500"> (due {{ $order->due_at->format('d M H:i') }})</span>
                    @if($order->isOverdue()) <span class="text-xs text-red-600 font-bold">OVERDUE</span> @endif
                @endif
            </li>
        @endforeach
        </ul>
        {{ $orders->links() ?? '' }}
    @endif
    @if(auth()->user()->isPencari())
        <a href="{{ route('tenant.work-orders.create') }}" class="btn">Buat Work Order</a>
    @endif
</div>
@endsection