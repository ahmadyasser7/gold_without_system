@php
    $customer = $supplier ?? null;
@endphp

@include('customers._form', [
    'customer' => $customer,
    'isModal' => $isModal ?? false,
    'isSupplierForm' => true,
])
