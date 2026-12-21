@props(['columns', 'message'])

<tr>
    <td colspan="{{ $columns }}" class="table-empty">
        <i class="fas fa-inbox" aria-hidden="true"></i>
        <p>{{ $message }}</p>
    </td>
</tr>
