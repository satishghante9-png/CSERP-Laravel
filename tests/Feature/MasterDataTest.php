<?php

namespace Tests\Feature;

use App\Models\CertificateType;
use App\Models\College;
use App\Models\Course;
use App\Models\Department;
use App\Models\FeeCategory;
use App\Models\Grade;
use App\Models\Trust;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    public function test_new_college_gets_logo_and_default_setup(): void
    {
        $this->loginAs('admin');
        $trust = Trust::first();
        $this->post(route('masters.store', 'colleges'), [
            'trust_id' => $trust->id, 'name' => 'New Test College', 'code' => 'NTC', 'city' => 'Nashik', 'is_active' => 1,
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $college = College::where('code', 'NTC')->firstOrFail();
        $this->assertNotEmpty($college->logo);
        $this->assertFileExists(public_path($college->logo));
        $this->assertSame(8, Grade::withoutGlobalScopes()->where('college_id', $college->id)->count());
        $this->assertSame(4, CertificateType::withoutGlobalScopes()->where('college_id', $college->id)->count());
        $this->assertGreaterThanOrEqual(5, FeeCategory::withoutGlobalScopes()->where('college_id', $college->id)->count());
        @unlink(public_path($college->logo));

        // duplicate code refused
        $this->post(route('masters.store', 'colleges'), ['trust_id' => $trust->id, 'name' => 'Duplicate', 'code' => 'NTC'])->assertSessionHasErrors('code');
    }

    public function test_master_crud_with_validation_and_college_stamp(): void
    {
        $admin = $this->loginAs('collegeadmin');
        $this->post(route('masters.store', 'departments'), ['name' => 'Department of Testing', 'code' => 'TST'])->assertSessionHasNoErrors();
        $dep = Department::where('code', 'TST')->firstOrFail();
        $this->assertSame($admin->college_id, $dep->college_id);
        $this->post(route('masters.store', 'departments'), ['name' => ''])->assertSessionHasErrors('name');

        $this->put(route('masters.update', ['departments', $dep->id]), ['name' => 'Dept of QA', 'code' => 'TST'])->assertSessionHasNoErrors();
        $this->assertSame('Dept of QA', $dep->fresh()->name);
        $this->delete(route('masters.destroy', ['departments', $dep->id]))->assertRedirect();
        $this->assertNull(Department::find($dep->id));
    }

    public function test_in_use_course_cannot_be_deleted_from_screen(): void
    {
        $this->loginAs('collegeadmin');
        $course = Course::whereHas('students')->first() ?? Course::first();
        $this->delete(route('masters.destroy', ['courses', $course->id]))->assertRedirect();
        $this->assertNotNull(Course::find($course->id), 'Course with students must not be deleted');
    }

    public function test_other_college_master_record_is_not_editable(): void
    {
        $this->loginAs('sitadmin');
        $foreign = Department::withoutGlobalScopes()->where('college_id', College::withoutGlobalScopes()->where('code', 'SCACS')->value('id'))->firstOrFail();
        $this->get(route('masters.edit', ['departments', $foreign->id]))->assertNotFound();
        $this->put(route('masters.update', ['departments', $foreign->id]), ['name' => 'Hijacked', 'code' => 'HJ'])->assertNotFound();
    }
}
