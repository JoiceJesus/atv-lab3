
import { api } from './api';
import { obterToken } from './authService';

export type Produto = {
  id: string;
  nome: string;
  comprado: boolean;
};

async function obterConfiguracao() {
  const token = await obterToken();

  if (!token) {
    throw new Error('Usuário não autenticado.');
  }

  return {
    headers: {
      Authorization: `Bearer ${token}`,
    },
  };
}

// Listar produtos
export async function listarProdutos() {
  const config = await obterConfiguracao();

  const resposta = await api.get('', {
    ...config,
    params: { acao: 'produtos' },
  });

  return resposta.data.produtos as Produto[];
}

// Cadastrar produto
export async function adicionarProduto(nome: string) {
  const config = await obterConfiguracao();

  const resposta = await api.post(
    '',
    { nome },
    {
      ...config,
      params: { acao: 'produtos' },
    }
  );

  return resposta.data;
}

// Atualizar produto
export async function atualizarProduto(
  id: string,
  dados: { nome?: string; comprado?: boolean }
) {
  const config = await obterConfiguracao();

  const resposta = await api.put(
    '',
    dados,
    {
      ...config,
      params: {
        acao: 'produto',
        id,
      },
    }
  );

  return resposta.data;
}

// Excluir produto
export async function excluirProduto(id: string) {
  const config = await obterConfiguracao();

  const resposta = await api.delete('', {
    ...config,
    params: {
      acao: 'produto',
      id,
    },
  });

  return resposta.data;
}
