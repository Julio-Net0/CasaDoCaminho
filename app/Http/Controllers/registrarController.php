<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Colaborador;
use App\Models\ColaboradorEvento;
use Illuminate\Support\Facades\Hash;

class registrarController extends Controller
{
    public function form(Request $request){
        $data = array();
        $data['cpf'] = $request->input('cpf');
        $data['id'] = $request->input('idprojeto');

        // Quem já tem cadastro precisa confirmar a senha antes de ver qualquer dado
        if(Colaborador::where('CPF', '=', $data['cpf'])->exists()){
            return view('site.verificarColaborador', compact('data'));
        }

        return view('site.registrar', compact('data'));
    }

    public function verificar(Request $request)
    {
        $request->validate([
            'CPF' => ['required', 'string'],
            'Senha' => ['required', 'string'],
        ]);

        $usuario = Colaborador::where('CPF', '=', $request->input('CPF'))->first();

        if(!isset($usuario) || !Hash::check($request->input('Senha'), $usuario->Senha)){
            return redirect('/')->with('danger', 'Senha inválida');
        }

        $data = array();
        $data['cpf'] = $usuario->CPF;
        $data['id'] = $request->input('id');

        if($this->jaParticipa($usuario->id, $data['id'])){
            return redirect('/')->with('danger', 'Você já participa desse evento');
        }

        $request->session()->regenerate();
        $request->session()->put('colaborador_verificado', $usuario->id);

        return view('site.participarEvento', compact('data', 'usuario'));
    }

    public function registrarParticipar(Request $request)
    {
        $data = new Colaborador();
        $data->CPF = $request->input('CPF');
        $data->Nome = $request->input('Nome');
        $data->Endereco = $request->input('Endereco');
        $data->Telefone = $request->input('Telefone');
        $data->Nascimento = $request->input('Nascimento');
        $data->Email = $request->input('Email');
        $data->Disponibilidade = $request->input('Disponibilidade');
        $data->Religiao = $request->input('Religiao');
        $data->Afinidade = $request->input('Afinidade');
        $data->Senha = Hash::make($request->input('Senha'));
        $data->save();

        $evento = new ColaboradorEvento();
        $evento->colaborador_id = $data->id;
        $evento->evento_id = $request->input('id');
        $evento->save();
        
        return redirect('/')->with('success', 'Colaborador cadastrado com sucesso');
    }
    
    public function participar(Request $request)
    {
        // Definido em verificar(), depois da conferência da senha
        $colaborador = Colaborador::find($request->session()->pull('colaborador_verificado'));

        if(!isset($colaborador)){
            return redirect('/')->with('danger', 'Confirme seu CPF e senha para participar');
        }

        if($this->jaParticipa($colaborador->id, $request->input('id'))){
            return redirect('/')->with('danger', 'Você já participa desse evento');
        }

        $data = new ColaboradorEvento();
        $data->colaborador_id = $colaborador->id;
        $data->evento_id = $request->input('id');
        $data->save();

        //Atualiza dados usuário
        $colaborador->Nome = $request->input('Nome');
        $colaborador->Endereco = $request->input('Endereco');
        $colaborador->Telefone = $request->input('Telefone');
        $colaborador->Nascimento = $request->input('Nascimento');
        $colaborador->Email = $request->input('Email');
        $colaborador->Disponibilidade = $request->input('Disponibilidade');
        $colaborador->Religiao = $request->input('Religiao');
        $colaborador->Afinidade = $request->input('Afinidade');
        $colaborador->save();

        return redirect('/')->with('success', 'Você está participando desse evento');
    }

    private function jaParticipa($colaboradorId, $eventoId): bool
    {
        return ColaboradorEvento::where('colaborador_id', '=', $colaboradorId)->where('evento_id', '=', $eventoId)->exists();
    }
}
