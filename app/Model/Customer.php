<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{ 
    protected $table = 'customers';
    protected $connection = 'klikigr';
    protected $fillable = ['kodemember'];       
    public $timestamps = false;
	 

}   
