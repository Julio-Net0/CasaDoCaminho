@extends('site.layout')
@section('title', 'Participar evento')
@section('body')
    <div class="card-body container">
        <h1 class="py-4">Participar evento</h1>
        <p>Este CPF já tem cadastro. Digite sua senha para continuar.</p>
        <form action="{{ route('verificaColaborador') }}" method="POST">
            @csrf
            <div class="form-group">
                <label for="CPF">CPF:</label>
                <input type="text" class="form-control" name="CPF" id="CPF" value="{{ $data['cpf'] }}" readonly required>
                <label for="Senha">Senha:</label>
                <input type="password" class="form-control" name="Senha" id="Senha" autocomplete="current-password" required>
                <input type="hidden" name="id" value="{{ $data['id'] }}">
            </div>
            <button type="submit" class="btn btn-success btn-sm mt-2">Continuar</button>
        </form>
    </div>
@endsection
