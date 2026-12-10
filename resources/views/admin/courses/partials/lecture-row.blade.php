@php
    $hasRowError = $key !== '__KEY__' && collect(['day', 'start_time', 'end_time', 'room'])
        ->contains(fn ($field) => $errors->has("lectures.{$key}.{$field}"));
@endphp

<div @class(['lecture-row', 'has-error' => $hasRowError])>
    <select name="lectures[{{ $key }}][day]" aria-label="Day" required>
        @foreach($days as $value => $label)
            <option value="{{ $value }}" @selected(($row['day'] ?? '') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <input type="time" name="lectures[{{ $key }}][start_time]" value="{{ $row['start_time'] ?? '' }}" aria-label="From" required>
    <input type="time" name="lectures[{{ $key }}][end_time]" value="{{ $row['end_time'] ?? '' }}" aria-label="To" required>
    <input type="text" name="lectures[{{ $key }}][room]" value="{{ $row['room'] ?? '' }}" placeholder="e.g. Hall A" aria-label="Room">
    <button type="button" class="icon-btn" data-remove-lecture title="Remove this time" aria-label="Remove this time">
        <i class="fa-solid fa-xmark"></i>
    </button>
</div>
