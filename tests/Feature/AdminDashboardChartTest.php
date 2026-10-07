<?php

use App\Models\User;

/**
 * نمودار داشبورد ادمین: Chart.js از npm (Vite)، نه CDN؛ داده‌ها روی data-chart خودِ canvas.
 */
test('the admin dashboard chart is self-hosted and carries its data on the canvas', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $html = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->getContent();
    expect($html)->not->toContain('cdn.jsdelivr.net/npm/chart.js')
        ->toContain('admin-dashboard')
        ->toMatch('/<canvas id="postsChart" height="100" data-chart=\'\{"labels":\[.*\],"data":\[[0-9,]*\]\}\'><\/canvas>/');
});
