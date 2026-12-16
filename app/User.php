<?php

namespace App;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
	use Notifiable;

	const ROLE_SUPER_ADMIN = 0;
	const ROLE_SALES       = 1;
	const ROLE_STAFF       = 2;
	const ROLE_ADMIN       = 3;

	public function isSuperAdmin()
	{
		return (int) $this->role === self::ROLE_SUPER_ADMIN;
	}

	public function isAdmin()
	{
		return (int) $this->role === self::ROLE_ADMIN;
	}

	public function isAdminOrSuper()
	{
		return in_array((int) $this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN], true);
	}

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = [
		'name', 'email', 'password', 'active', 'role'
	];

	/**
	 * The attributes that should be hidden for arrays.
	 *
	 * @var array
	 */
	protected $hidden = [
		'password', 'remember_token',
	];

	/**
	 * The attributes that should be cast to native types.
	 *
	 * @var array
	 */
	protected $casts = [
		'email_verified_at' => 'datetime',
	];
	
	public function brand(){
	    return $this->hasMany('App\Model\Brand');
	}
}
