@extends('errors.layout', [
  'code' => 500,
  'heading' => 'Something went wrong on our side.',
  'text' => 'The problem has been logged. Please try again in a moment, or contact us if it keeps happening.',
  'retry' => true,
])
