@extends('site.layout')
@section('title', 'Cadastrar Colaborador')
@section('body')
    <div class="card-body container">
        <h1 class="py-4">Participar evento</h1>
        <form action="/registrar/participar" method="POST">
            @csrf
            <div class="form-group">
                <label for="titulo">CPF:</label>
                <input type="text" class="form-control" name="" placeholder="Disabled input" aria-label="Disabled input example" disabled value="{{$data['cpf']}}" required>
                <label for="titulo">E-mail:</label>
                <input type="email" class="form-control" name="Email" id="Email" value="{{$usuario->Email}}" required/>
                <label for="titulo">Nome:</label>
                <input type="text" class="form-control" name="Nome" id="Nome" value="{{$usuario->Nome}}" required/>
                <label for="descricao">Endereço:</label>
                <input type="text" class="form-control" name="Endereco" id="Endereco" value="{{$usuario->Endereco}}" required>
                <label for="imagem">Telefone:</label>
                <input type="text" class="form-control" name="Telefone" id="Telefone" value="{{$usuario->Telefone}}" required>
                <label for="titulo">Nascimento:</label>
                <input type="date" class="form-control" name="Nascimento" id="Nascimento" value="{{$usuario->Nascimento}}" required/>
                <label for="titulo">Disponibilidade:</label>
                <input type="text" class="form-control" name="Disponibilidade" id="Disponibilidade" value="{{$usuario->Disponibilidade}}" required/>
                <label for="titulo">Religião:</label>
                <input type="text" class="form-control" name="Religiao" id="Religiao" value="{{$usuario->Religiao}}" required/>
                <label for="titulo">Afinidade:</label>
                <input type="text" class="form-control" name="Afinidade" id="Afinidade" value="{{$usuario->Afinidade}}" required/>
                <input type="hidden"name="id" id="id" value="{{$data['id']}}">
            </div>
            <button type="submit" class="btn btn-success btn-sm mt-2">Salvar</button>
        </form>
    </div>
@endsection
@section('script')
    <script type="module">
        $().ready(function() {
            let numberMask = new Inputmask('+99(99)99999-9999')
            numberMask.mask('#Telefone')
        });
    </script>
@endsection