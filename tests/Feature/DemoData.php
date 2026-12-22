<?php
App\Models\User::create(['name' => 'Demo Coordinator', 'email' => 'coordinator@example.test', 'password' => 'password123', 'role' => 'coordinator']);
App\Models\User::create(['name' => 'Demo Security', 'email' => 'security@example.test', 'password' => 'password123', 'role' => 'security']);
App\Models\User::create(['name' => 'Demo Student', 'email' => 'student@example.test', 'password' => 'password123', 'role' => 'student']);
App\Models\LostReport::factory()->count(3)->create(['user_id' => App\Models\User::where('email', 'student@example.test')->value('id')]);