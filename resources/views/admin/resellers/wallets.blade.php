@extends('layouts.admin')
@section('title', 'Reseller wallets')
@section('content')
<h1 class="h1 mb-4">Reseller wallets</h1>
@include('shared.table', ['rows' => $resellers, 'columns' => [
    'Reseller' => fn ($w) => $w['r']->company_name, 'Code' => fn ($w) => $w['r']->code, 'Balance' => fn ($w) => inr($w['balance']),
    'Ledger check' => fn ($w) => $w['check']['ok'] ? '✓ Reconciled' : '⚠ Mismatch ('.inr($w['check']['ledger']).')',
], 'link' => fn ($w) => route('admin.wallets.show', $w['r'])])
<p class="help mt-3">Wallet balances are a liability (prepaid purchasing balance), not revenue. Total: {{ inr($resellers->sum('balance')) }}</p>
@endsection
