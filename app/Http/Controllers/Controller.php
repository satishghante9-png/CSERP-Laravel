<?php

namespace App\Http\Controllers;

use App\Support\Tenancy;

abstract class Controller
{
    /** College id for creating records; redirects back with a message when "All colleges" is selected. */
    protected function collegeId(): int
    {
        $id = Tenancy::activeCollegeId();
        if (! $id) {
            abort(redirect()->back()->with('warning', 'Please select a college from the top bar first.'));
        }

        return $id;
    }

    protected function perPage(): int
    {
        return (int) min(max((int) request('per_page', 20), 10), 100);
    }
}
