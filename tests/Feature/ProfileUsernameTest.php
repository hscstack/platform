<?php

use App\Models\User;

test('new user automatically gets default student_{id} username on creation', function () {
    $user = User::create([
        'name' => 'Tajim Ahmed',
        'email' => 'tajim@example.com',
    ]);

    expect($user->username)->toBe("student_{$user->id}");
});

test('authenticated user can update their username in profile', function () {
    $user = User::factory()->create([
        'username' => 'student_1',
    ]);

    $response = $this->actingAs($user)->put('/profile', [
        'name' => $user->name,
        'username' => 'custom_tajim',
    ]);

    $response->assertRedirect(route('user.profile', ['username' => 'custom_tajim']));
    expect($user->fresh()->username)->toBe('custom_tajim');
});

test('user cannot update username to one already taken by someone else', function () {
    User::factory()->create([
        'username' => 'existing_user',
    ]);

    $user = User::factory()->create([
        'username' => 'my_user',
    ]);

    $response = $this->actingAs($user)->put('/profile', [
        'name' => $user->name,
        'username' => 'existing_user',
    ]);

    $response->assertSessionHasErrors(['username']);
    expect($user->fresh()->username)->toBe('my_user');
});

test('user can submit profile without changing their existing username', function () {
    $user = User::factory()->create([
        'username' => 'my_handle',
    ]);

    $response = $this->actingAs($user)->put('/profile', [
        'name' => 'Updated Name',
        'username' => 'my_handle',
    ]);

    $response->assertRedirect(route('user.profile', ['username' => 'my_handle']));
    expect($user->fresh()->name)->toBe('Updated Name');
    expect($user->fresh()->username)->toBe('my_handle');
});

test('username update shows clear validation message when format is invalid (e.g. dots)', function () {
    $user = User::factory()->create([
        'username' => 'valid_user',
    ]);

    $response = $this->actingAs($user)->put('/profile', [
        'name' => $user->name,
        'username' => 'invalid.user',
    ]);

    $response->assertSessionHasErrors([
        'username' => "Username can only contain letters, numbers, and underscores. Dots aren't allowed.",
    ]);
});

test('username update shows clear validation message when username is already taken', function () {
    User::factory()->create([
        'username' => 'taken_user',
    ]);

    $user = User::factory()->create([
        'username' => 'valid_user',
    ]);

    $response = $this->actingAs($user)->put('/profile', [
        'name' => $user->name,
        'username' => 'taken_user',
    ]);

    $response->assertSessionHasErrors([
        'username' => 'This username is already taken. Please choose another one.',
    ]);
});
