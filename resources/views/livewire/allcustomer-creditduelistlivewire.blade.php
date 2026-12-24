<style>
    .customer-note-cell {
        min-width: 280px;
        vertical-align: top;
        background: #fffdf5;
        
    }

    .customer-note-cell textarea {
        min-height: 58px;
        resize: vertical;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: .9rem;
    }

    .customer-note-cell textarea:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .15);
    }
</style>

<div class="container">
    <button class="button mb-2 btn btn-primary" wire:click="generateallcustomerPDF">
        <i class="fas fa-file-pdf icon"></i> DOWNLOAD PDF
    </button>

    <span> 
        @if (!$all->isEmpty())
    <!-- Content to display when $all is not empty -->
    <!-- For example, you can display the count of items -->
    Total Credit Customer No: {{ $all->count() }}
@else
    <!-- Content to display when $all is empty -->
    No items found.
@endif
    </span>

    <div class="card">
        <div class="card-header">
            <a href="{{ route('companys.create') }}"><img src="https://img.icons8.com/glyph-neue/50/40C057/plus-2-math.png"/></a>
            <span class="me-5 fw-bold">Total Credit: <span class="h2 text-success">{{ number_format((float) $totalDebitCreditDifferencewhole, 2) }} </span> </span>

            Total Credit of This Page: <span class="h5"><b>{{ number_format((float) $totalDebitCreditDifference, 2) }}</b></span><i class="fas fa-arrow-down"></i>
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Total Advance Payment: <span class="h3"><b>{{ number_format((float) $totalNegativeDebitCreditDifference, 2) }}</b></span>

            <div class="mt-3 mb-2">
                <input
                    type="text"
                    class="form-control border-warning border border-3"
                    style="max-width: 420px;"
                    wire:model.debounce.350ms="searchTerm"
                    placeholder="Search customer name, id or phone"
                >
            </div>

            @if($noteSaved)
                <div class="alert alert-success py-2 mb-0" role="status">
                    Customer note saved successfully.
                </div>
            @endif
            
            <!-- Filter dropdown for sorting -->
            <select class="form-select float-end border-warning border border-5" style="width: 300px;" wire:model="sortBy">
                <option value="">Sort By</option>
                <option value="asc">Low to High</option>
                <option value="desc">High to Low</option> 
                <option value="date_asc">Oldest First</option>
                <option value="date_desc">Newest First</option> 
                <option value="redlist">Redlist Customer</option>
                <option value="credittime_expired">Credit Limit Time Expired</option>
                <option value="shop">Shop only</option>
                <option value="shop_credit_expired">Shop with Credit Time Expired</option>




            </select>
        </div>
        <div class="card-body">
            <table>
                <thead> 
                    <tr>
                        <th>S.N</th>
                        <th>Customer Id</th>
                        <th>Customer Name </th>
                        <th>Total Due Amount</th>
                        <th>Date</th>
                        <th style="min-width: 280px;">Customer Notes</th>
                    </tr>
                </thead>
                <tbody>

                  

                    @php
                        $sn = ($all->currentPage() - 1) * $all->perPage() + 1;
                    @endphp

                    @if (!$all->isEmpty())
                        @foreach ($all as $item)
                            @if ($item->debit_credit_difference != 0)

                              {{-- //forredlist --}}
                                    @php
                                         $isOld = \Carbon\Carbon::parse($item->latest_date)->lte(now()->subYear());
                                     @endphp
                                <tr wire:key="credit-customer-{{ $item->customerid }}">
                                    <td>{{ $sn++ }}</td>
                                    {{-- <td data-label="Customer Id"><b>{{ $item->customerid }}</b></td> --}}
                                    <td data-label="Customer Id">
                                        <b>
                                            {{ $item->customerid }}
                                            @if($isOld)
                                                (Redlist)
                                            @endif

                                            @if(!is_null($item->credit_limit_days))
                                            <small class="text-muted">
                                                credit time: {{ $item->credit_limit_days }} days
                                            </small>
                                            @endif
                                        
                                        </b>
                                    </td>

                                    <td data-label="Customer Name"><b>{{ $item->cname }}</b>  &nbsp; ({{ $item->cphoneno }})</td>
                                    <td data-label="Total Due Amount"><b>{{ number_format((float) $item->debit_credit_difference, 2) }}
                                        @if ($item->debit_credit_difference >= -100 && $item->debit_credit_difference <= 100)
                                        <a 
                                        href="{{ route('cpayments.create', [
                                            'customerid' => $item->customerid,
                                            'particulars' => 'discount',
                                            'voucher_type' => 'discount',
                                            'amount' => $item->debit_credit_difference,
                                            'cname' => $item->cname,


                                            'laptop' => 'acer'

                                        ]) }}" 
                                        class="btn btn-outline-warning btn-sm ms-2 border-2 rounded-pill"
                                        target="_self" {{-- ensures regular navigation, avoids Livewire interference --}}
                                        onclick="event.stopPropagation();">
                                        Discount
                                    </a>
                                                                           
                                        @endif
                                    </td>
                                    <td data-label="Total Due Amount"><b>{{ $item->latest_date  }} 
                                        <small class="text-muted">
                                        {{ \Carbon\Carbon::parse($item->latest_date)->diffInDays(now()) }} days
                                        
                                        </small>
                                </b></td>

                                    <td data-label="Customer Notes" class="customer-note-cell">
                                        <textarea
                                            wire:model.defer="customerNotes.{{ $item->customerid }}"
                                            class="form-control form-control-sm"
                                            rows="2"
                                            maxlength="1000"
                                            placeholder="Add a note about this customer..."
                                        ></textarea>
                                        @if($errors->has('customerNotes.' . $item->customerid))
                                            <small class="text-danger d-block mt-1">
                                                {{ $errors->first('customerNotes.' . $item->customerid) }}
                                            </small>
                                        @endif
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-primary mt-2"
                                            wire:click="saveCustomerNote({{ $item->customerid }})"
                                        >
                                            <i class="fas fa-save me-1"></i> Save Note
                                        </button>
                                    </td>

                                </tr>
                            @endif
                        @endforeach
                    @else
                        <tr>
                            <td colspan="6"><h3>No Record Found !!!!</h3></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        <div class="card-footer text-muted">
            {{ $all->links() }}
        </div>

        <button class="button  mb-2 btn btn-primary " wire:click="generateallcustomerPDF">
            <i class="fas fa-file-pdf icon"></i> DOWNLOAD PDF
        </button>
    </div>
</div>

<div class="card mt-5 shadow" id="discountFormCard" style="display: none;">
    <div class="card-header bg-warning text-white fw-bold">
        Apply Discount
    </div>
   
</div>
