@extends('layouts.app')
@section('content')
<div class="mb-4 flex justify-end"><x-button href="{{ route('lpj.budget-import.create', $lpj) }}" variant="outline">Impor Excel/CSV</x-button></div>
<livewire:lpj.wizard :lpj="$lpj" />
@endsection
