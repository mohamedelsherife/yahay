{{--
    One selectable group. The reason it can't be taken ($option['blocked']) is only
    shown when the student clicks the submit button.
    Expects: $option (group, lectures, seatsLeft, blocked), $summary, $checked.
--}}
@php($group = $option['group'])
<label class="group-option">
    <input type="radio" name="course_group_id" value="{{ $group->id }}"
           data-summary="{{ $summary }}"
           data-blocked="{{ $option['blocked'] }}"
           @checked($checked)>
    <span class="group-option__body">
        <span class="group-option__name">{{ $group->name }}</span>
        @if($group->instructor)
            <span class="muted">{{ $group->instructor }}</span>
        @endif
        <span class="group-option__times">
            @forelse($option['lectures'] as $lecture)
                <span class="time-chip">{{ $lecture->label }}@if($lecture->room) · {{ $lecture->room }}@endif</span>
            @empty
                <span class="muted">No lecture times set</span>
            @endforelse
        </span>
    </span>
    <span @class(['seats', 'seats--full' => $option['seatsLeft'] === 0, 'seats--low' => $option['seatsLeft'] !== null && $option['seatsLeft'] > 0 && $option['seatsLeft'] <= 5])>
        @if($option['seatsLeft'] === null)
            Open
        @elseif($option['seatsLeft'] === 0)
            Full
        @else
            {{ $option['seatsLeft'] }} {{ Str::plural('seat', $option['seatsLeft']) }} left
        @endif
    </span>
</label>
