    <tr>
        <td style="background: #fff">
            {{-- {{ $key + 1 }}.{{ $keys + 1 }} --}}
        </td>
        <td>{{ $children->name }}
        </td>
        <td>{{ $children->slug }}
        </td>
        <td>{{ $children->parent_id ? $children->parent->name : 'Không' }}
        </td>
        <td>
            <a href="{{ route('admin.category.edit', $children->id) }}" class="btn btn-info btn-sm"><i
                    class="feather icon-edit"></i>&nbsp;Sửa
            </a>
            <a href="{{ route('admin.category.delete', $children->id) }}" class="btn btn-danger btn-sm"><i
                    class="feather icon-trash-2"></i>&nbsp;Xoá
            </a>

        </td>
    </tr>
    {{-- @if ($children->child->count()){
        @foreach ($children->child as $child)
            @include('admin.category.child', ['child' => $child])
        @endforeach
    @endif --}}
