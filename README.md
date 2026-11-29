# Symfony E-commerce Store

> **Work in progress**

An e-commerce online store built with Symfony 8, following Domain-Driven Design (DDD) principles. EasyAdmin will be used for content management.

## About the project

This project is for developers who are learning Symfony and want to understand how to build a monolithic application from the ground up. There are not many examples out there, and most of them are simple pet projects. My goal is to show a real-world, production-ready monolithic e-commerce store.

My process starts with a folder of ready-made frontend markup and styles. I break it down into Twig templates and then populate them with real data from the application.

When the project is finished, I will attach a database dump and a `docker-compose` file, so you will be able to launch the application with a single command.

## Admin

After configuring the database and applying migrations, create the first administrator:

```bash
php bin/console doctrine:migrations:migrate
php bin/console app:create-admin-user
```
