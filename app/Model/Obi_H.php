<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class Obi_H extends Model
{
    protected $table = 'TBTR_OBI_H';

    protected $connection = 'simplg';

    public $timestamps = false;

    public function change($con){
      $this->connection = $con;
    }
}
