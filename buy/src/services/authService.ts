
import AsyncStorage from '@react-native-async-storage/async-storage';
import { api } from './api';

const CHAVE_TOKEN = '@buy:token';

// Cadastrar usuário
export async function cadastrarUsuario(
  nome: string,
  email: string,
  senha: string
) {
  const resposta = await api.post(
    '',
    { nome, email, senha },
    { params: { acao: 'cadastro' } }
  );

  return resposta.data;
}

// Fazer login
export async function loginUsuario(
  email: string,
  senha: string
) {
  const resposta = await api.post(
    '',
    { email, senha },
    { params: { acao: 'login' } }
  );

  const token = resposta.data.token;

  await AsyncStorage.setItem(CHAVE_TOKEN, token);

  return resposta.data;
}

// Recuperar token
export async function obterToken() {
  return await AsyncStorage.getItem(CHAVE_TOKEN);
}

// Encerrar sessão local
export async function sairUsuario() {
  await AsyncStorage.removeItem(CHAVE_TOKEN);
}
