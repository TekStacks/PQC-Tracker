@extends('errors::minimal')

@section('title', 'Not done')
@section('code', '409')
@section('message', $exception->getMessage())
