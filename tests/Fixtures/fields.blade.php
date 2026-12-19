<label data-fixture-fields="{{ $operation }}">
    Fixture points
    <input name="extensions[fixture.estimate][points]" value="{{ old('extensions')['fixture.estimate']['points'] ?? '' }}">
</label>
@error('extensions.fixture.estimate.points')
    <p>{{ $message }}</p>
@enderror
