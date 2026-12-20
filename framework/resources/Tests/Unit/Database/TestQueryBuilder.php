<?php

declare(strict_types = 1);

use Framework\Database\Query\ColType;
use Framework\Database\Query\Condition;
use Framework\Database\Query\QueryBuilder;
use Framework\Database\Query\SortOrder;
use Framework\Database\Query\WhereCombine;
use Framework\Database\Query\WhereQueryBuilder;

return new class extends \Framework\Test\TestCase
{
    public function testSelect(): void
    {
        $queryBuilder = QueryBuilder::new('users');
        $this->assertEquals('SELECT * FROM `users`', $queryBuilder->build());
        $this->assertTrue($queryBuilder->isWhereEmpty());
        $this->assertEquals('', $queryBuilder->getColTypes());
        $this->assertEquals([], $queryBuilder->getValues());

        $queryBuilder = QueryBuilder::new('users')->select('id');
        $this->assertEquals('SELECT id FROM `users`', $queryBuilder->build());
        $this->assertTrue($queryBuilder->isWhereEmpty());
        $this->assertEquals('', $queryBuilder->getColTypes());
        $this->assertEquals([], $queryBuilder->getValues());

        $queryBuilder = QueryBuilder::new('users')->select('id')->select('username');
        $this->assertEquals('SELECT id, username FROM `users`', $queryBuilder->build());
        $this->assertTrue($queryBuilder->isWhereEmpty());
        $this->assertEquals('', $queryBuilder->getColTypes());
        $this->assertEquals([], $queryBuilder->getValues());
    }

    public function testWhere(): void
    {
        $queryBuilder = QueryBuilder::new('users')->where(ColType::Int, 'id', Condition::Equal, 42);
        $this->assertEquals('SELECT * FROM `users` WHERE `id` = ?', $queryBuilder->build());
        $this->assertFalse($queryBuilder->isWhereEmpty());
        $this->assertEquals('i', $queryBuilder->getColTypes());
        $this->assertEquals([42], $queryBuilder->getValues());

        $queryBuilder = QueryBuilder::new('users')
            ->where(ColType::Int, 'id', Condition::Equal, 42)
            ->where(ColType::Str, 'username', Condition::Like, '%abc%');
        $this->assertEquals('SELECT * FROM `users` WHERE `id` = ? AND `username` LIKE ?', $queryBuilder->build());
        $this->assertFalse($queryBuilder->isWhereEmpty());
        $this->assertEquals('is', $queryBuilder->getColTypes());
        $this->assertEquals([42, '%abc%'], $queryBuilder->getValues());

        $queryBuilder = QueryBuilder::new('users')
            ->where(ColType::Int, 'id', Condition::Equal, 42)
            ->where(ColType::Null, 'username', Condition::Is, 'NULL', WhereCombine::Or);
        $this->assertEquals('SELECT * FROM `users` WHERE `id` = ? OR `username` IS NULL', $queryBuilder->build());
        $this->assertFalse($queryBuilder->isWhereEmpty());
        $this->assertEquals('i', $queryBuilder->getColTypes());
        $this->assertEquals([42], $queryBuilder->getValues());

        $queryBuilder = QueryBuilder::new('users')
            ->where(ColType::Int, 'id', Condition::In, [1, 3, 5])
            ->where(ColType::Null, 'username', Condition::IsNot, 'NULL');
        $this->assertEquals('SELECT * FROM `users` WHERE `id` IN (?, ?, ?) AND `username` IS NOT NULL', $queryBuilder->build());
        $this->assertFalse($queryBuilder->isWhereEmpty());
        $this->assertEquals('iii', $queryBuilder->getColTypes());
        $this->assertEquals([1, 3, 5], $queryBuilder->getValues());
    }

    public function testOrderBy(): void
    {
        $queryBuilder = QueryBuilder::new('users')->orderBy('username', SortOrder::Desc);
        $this->assertEquals('SELECT * FROM `users` ORDER BY `username` DESC', $queryBuilder->build());
        $this->assertTrue($queryBuilder->isWhereEmpty());
        $this->assertEquals('', $queryBuilder->getColTypes());
        $this->assertEquals([], $queryBuilder->getValues());

        $queryBuilder = QueryBuilder::new('users')
            ->orderBy('username', SortOrder::Desc)
            ->orderBy('createdAt', SortOrder::Asc);
        $this->assertEquals('SELECT * FROM `users` ORDER BY `username` DESC, `createdAt` ASC', $queryBuilder->build());
        $this->assertTrue($queryBuilder->isWhereEmpty());
        $this->assertEquals('', $queryBuilder->getColTypes());
        $this->assertEquals([], $queryBuilder->getValues());
    }

    public function testJoin(): void
    {
        $queryBuilder = QueryBuilder::new('deliveryNotes')
            ->join('suppliers', 'id', 'supplierId', 'name AS supplierName')
            ->join('products', 'id', 'productId', ['name AS productName', 'unit']);

        $this->assertEquals(
            'SELECT `deliveryNotes`.*, `suppliers`.`name` AS `supplierName`, `products`.`name` AS `productName`, `products`.`unit` FROM `deliveryNotes` LEFT JOIN `suppliers` ON `suppliers`.`id` = `deliveryNotes`.`supplierId` LEFT JOIN `products` ON `products`.`id` = `deliveryNotes`.`productId`',
            $queryBuilder->build()
        );
        $this->assertTrue($queryBuilder->isWhereEmpty());
        $this->assertEquals('', $queryBuilder->getColTypes());
        $this->assertEquals([], $queryBuilder->getValues());
    }

    public function testWhereQueryBuilderCanJoinAndSelect(): void
    {
        $queryBuilder = WhereQueryBuilder::new('deliveryNotes')
            ->select('`deliveryNotes`.`id`')
            ->join('suppliers', 'id', 'supplierId', 'name AS supplierName');

        $this->assertEquals(
            'SELECT `deliveryNotes`.`id`, `suppliers`.`name` AS `supplierName` FROM `deliveryNotes` LEFT JOIN `suppliers` ON `suppliers`.`id` = `deliveryNotes`.`supplierId`',
            $queryBuilder->build()
        );
    }
};
