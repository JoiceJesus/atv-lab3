
import React, { useState, useEffect } from 'react';

import {
  View,
  ActivityIndicator,
  StyleSheet,
} from 'react-native';

import { Home } from './src/App/Home/Home';
import { Login } from './src/App/Login';
import { Cadastro } from './src/App/Cadastro';

import {
  obterToken,
  sairUsuario,
} from './src/services/authService';

export default function App() {
  const [tela, setTela] = useState('carregando');

  // Verificar se existe um token salvo
  useEffect(() => {
    async function verificarLogin() {
      try {
        await sairUsuario();
        const token = await obterToken();

        if (token) {
          setTela('home');
        } else {
          setTela('login');
        }
      } catch (erro) {
        setTela('login');
      }
    }

    verificarLogin();
  }, []);

  if (tela === 'carregando') {
    return (
      <View style={styles.carregando}>
        <ActivityIndicator size="large" color="#2c46B1" />
      </View>
    );
  }

  if (tela === 'cadastro') {
    return (
      <Cadastro
        irParaLogin={() => setTela('login')}
      />
    );
  }

  if (tela === 'login') {
    return (
      <Login
        aoEntrar={() => setTela('home')}
        irParaCadastro={() => setTela('cadastro')}
      />
    );
  }

  return <Home />;
}

const styles = StyleSheet.create({
  carregando: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: '#fff',
  },
});
