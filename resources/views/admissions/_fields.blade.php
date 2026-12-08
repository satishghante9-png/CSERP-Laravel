{{-- Shared applicant fields. Variables: $app, $public (bool) --}}
@php($cats = array_combine(\App\Models\AdmissionApplication::CATEGORIES, \App\Models\AdmissionApplication::CATEGORIES))
<div class="section-title">Personal Details</div>
<div class="row g-3">
    <x-input name="first_name" label="First Name" :value="$app->first_name" required col="col-md-4" />
    <x-input name="middle_name" label="Middle / Father's Name" :value="$app->middle_name" col="col-md-4" />
    <x-input name="last_name" label="Surname" :value="$app->last_name" col="col-md-4" />
    <x-select name="gender" label="Gender" :options="['male' => 'Male', 'female' => 'Female', 'other' => 'Other']" :value="$app->gender" required col="col-md-3" />
    <x-input name="dob" label="Date of Birth" type="date" :value="$app->dob?->format('Y-m-d')" required col="col-md-3" />
    <x-select name="category" label="Category" :options="$cats" :value="$app->category" required col="col-md-3" />
    <x-select name="blood_group" label="Blood Group" :options="array_combine(['A+','A-','B+','B-','O+','O-','AB+','AB-'], ['A+','A-','B+','B-','O+','O-','AB+','AB-'])" :value="$app->blood_group" col="col-md-3" />
    <x-input name="phone" label="Mobile Number" :value="$app->phone" required col="col-md-4" maxlength="10" inputmode="numeric" />
    <x-input name="email" label="Email" type="email" :value="$app->email" col="col-md-4" />
    <x-input name="aadhaar_no" label="Aadhaar Number" :value="$app->aadhaar_no" col="col-md-4" maxlength="12" inputmode="numeric" />
    <x-input name="religion" label="Religion" :value="$app->religion" col="col-md-4" />
    <x-input name="nationality" label="Nationality" :value="$app->nationality ?? 'Indian'" required col="col-md-4" />
    <div class="col-md-4"><label class="form-label {{ ($public ?? false) ? 'required' : '' }}">Passport Photo</label>
        <input type="file" name="photo" accept=".jpg,.jpeg,.png" class="form-control @error('photo') is-invalid @enderror" @required($public ?? false)>
        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">JPG/PNG, max 2 MB.</div></div>
</div>
<div class="section-title">Parent / Guardian Details</div>
<div class="row g-3">
    <x-input name="father_name" label="Father's / Guardian's Name" :value="$app->father_name" required col="col-md-4" />
    <x-input name="mother_name" label="Mother's Name" :value="$app->mother_name" col="col-md-4" />
    <x-input name="guardian_phone" label="Parent Mobile" :value="$app->guardian_phone" col="col-md-4" maxlength="10" />
    <x-input name="parent_occupation" label="Parent Occupation" :value="$app->parent_occupation" col="col-md-4" />
    <x-input name="annual_income" label="Annual Family Income (₹)" type="number" :value="$app->annual_income" col="col-md-4" min="0" />
</div>
<div class="section-title">Address</div>
<div class="row g-3">
    <x-textarea name="address" label="Address" :value="$app->address" required col="col-md-6" rows="2" />
    <x-input name="city" label="City / Village" :value="$app->city" required col="col-md-2" />
    <x-input name="state" label="State" :value="$app->state ?? 'Maharashtra'" required col="col-md-2" />
    <x-input name="pincode" label="PIN Code" :value="$app->pincode" required col="col-md-2" maxlength="6" />
</div>
<div class="section-title">Previous Education</div>
<div class="row g-3">
    <x-input name="previous_qualification" label="Qualifying Exam (e.g. HSC / SSC / Graduation)" :value="$app->previous_qualification" required col="col-md-4" />
    <x-input name="previous_institution" label="School / College" :value="$app->previous_institution" col="col-md-4" />
    <x-input name="board_university" label="Board / University" :value="$app->board_university" col="col-md-4" />
    <x-input name="passing_year" label="Passing Year" type="number" :value="$app->passing_year" col="col-md-3" />
    <x-input name="percentage" label="Percentage / CGPA %" type="number" step="0.01" :value="$app->percentage" required col="col-md-3" min="0" max="100" />
</div>
