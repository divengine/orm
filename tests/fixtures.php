<?php

namespace divengine\tests;

use divengine\orm;

/** A row of the product table */
class Product extends orm
{
    protected $__map_type = self::RECORD;
    protected $__map_name = 'product';
    protected $__map_identity = 'id = :id';

    public $id = self::AUTOMATIC;
    public $name;
    public $price;
}

/** The product table, each row a Product */
class Products extends orm
{
    protected $__map_type = self::TABLE;
    protected $__map_name = 'product';
    protected $__map_class = Product::class;
}

/** A row class that is not an orm: it has no setData() */
class PlainProduct
{
    public $id;
    public $name;
    public $price;
}

/** The product table, each row a PlainProduct */
class PlainProducts extends orm
{
    protected $__map_type = self::TABLE;
    protected $__map_name = 'product';
    protected $__map_class = PlainProduct::class;
}

/** No map name: it comes from the class name */
class OrderLine extends orm
{
}

/** A map name in a schema */
class Invoice extends orm
{
    protected $__map_schema = 'billing';
}
