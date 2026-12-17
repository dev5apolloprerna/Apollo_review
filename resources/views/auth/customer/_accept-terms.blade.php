{{-- Terms & Conditions acceptance: same block on "Accept our terms" and on "Set your password" (customers added by a reseller). --}}
<div class="space-y-3 rounded-xl border border-[#C58C91]/30 bg-white/30 p-3">
    <div>
        <label class="flex cursor-pointer items-start gap-3 text-xs leading-relaxed text-[#4A1D2F]">
            <input type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))>
            <span>
                I accept the
                <a href="{{ route('policy', 'terms-and-conditions') }}" target="_blank" rel="noopener noreferrer" class="mr-text-link underline">Terms and Conditions</a>
                and
                <a href="{{ route('policy', 'acceptable-use-policy') }}" target="_blank" rel="noopener noreferrer" class="mr-text-link underline">Acceptable Use Policy</a>.
            </span>
        </label>
        @error('accept_terms')<p class="mr-field-error">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="flex cursor-pointer items-start gap-3 text-xs leading-relaxed text-[#4A1D2F]">
            <input type="checkbox" name="accept_privacy" value="1" required @checked(old('accept_privacy'))>
            <span>
                I have read the
                <a href="{{ route('policy', 'privacy-policy') }}" target="_blank" rel="noopener noreferrer" class="mr-text-link underline">Privacy Policy</a>.
            </span>
        </label>
        @error('accept_privacy')<p class="mr-field-error">{{ $message }}</p>@enderror
    </div>
</div>

<p class="text-xs leading-relaxed text-[#80666F]">
    For your protection we record the date and time of your acceptance and your IP address
    ({{ request()->ip() }}).
</p>
