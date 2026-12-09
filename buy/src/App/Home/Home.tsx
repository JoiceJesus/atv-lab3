
import React, { useState, useEffect } from 'react';

import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  FlatList,
} from 'react-native';

import { styles } from './styles';

import {
  listarProdutos,
  adicionarProduto as cadastrarProdutoAPI,
  atualizarProduto,
  excluirProduto,
  Produto,
} from '../../services/produtoService';

export function Home() {
  const [produto, setProduto] = useState('');
  const [produtos, setProdutos] = useState<Produto[]>([]);
  const [aba, setAba] = useState('Comprados');
  const [carregado, setCarregado] = useState(false);
  const [salvando, setSalvando] = useState(false);

  // Carregar produtos do banco de dados
  useEffect(() => {
    async function carregarProdutos() {
      try {
        const dados = await listarProdutos();
        setProdutos(dados);
      } catch (erro) {
        console.log('Erro ao carregar produtos:', erro);
      } finally {
        setCarregado(true);
      }
    }

    carregarProdutos();
  }, []);

  // Adicionar produto no banco de dados
  async function adicionarProduto() {
    if (produto.trim() === '' || salvando) {
      return;
    }

    try {
      setSalvando(true);

      await cadastrarProdutoAPI(produto.trim());

      const listaAtualizada = await listarProdutos();

      setProdutos(listaAtualizada);
      setProduto('');
      setAba('Pendentes');

    } catch (erro) {
      console.log('Erro ao cadastrar produto:', erro);
    } finally {
      setSalvando(false);
    }
  }

  // Alterar status do produto no banco
  async function alternarStatus(id: string) {
    const item = produtos.find((p) => p.id === id);

    if (!item) return;

    try {
      await atualizarProduto(id, {
        comprado: !item.comprado,
      });

      const listaAtualizada = await listarProdutos();
      setProdutos(listaAtualizada);

    } catch (erro) {
      console.log('Erro ao atualizar produto:', erro);
    }
  }

  // Excluir produto do banco de dados
  async function removerProduto(id: string) {
    try {
      await excluirProduto(id);

      const listaAtualizada = await listarProdutos();
      setProdutos(listaAtualizada);

    } catch (erro) {
      console.log('Erro ao excluir produto:', erro);
    }
  }

  const produtosFiltrados = produtos.filter((item) =>
    aba === 'Comprados'
      ? item.comprado
      : !item.comprado
  );

  return (
    <View style={styles.container}>

      {/* Cabeçalho */}
      <View style={styles.header}>

        <TextInput
          style={styles.input}
          placeholder="O que você precisa"
          placeholderTextColor="#333"
          value={produto}
          onChangeText={setProduto}
        />

        <TouchableOpacity
          style={styles.botao}
          onPress={adicionarProduto}
          disabled={salvando}
        >
          <Text style={styles.textoBotao}>
            {salvando ? 'Salvando...' : 'Adicionar'}
          </Text>
        </TouchableOpacity>

      </View>

      {/* Área da lista */}
      <View style={styles.listaContainer}>

        {/* Abas */}
        <View style={styles.abas}>

          <TouchableOpacity
            style={styles.aba}
            onPress={() => setAba('Comprados')}
          >
            <Text
              style={[
                styles.iconeAba,
                aba === 'Comprados' && styles.abaAtiva,
              ]}
            >
              {aba === 'Comprados' ? '✓' : '○'}
            </Text>

            <Text
              style={[
                styles.textoAba,
                aba === 'Comprados' && styles.textoAtivo,
              ]}
            >
              Comprados
            </Text>
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.aba}
            onPress={() => setAba('Pendentes')}
          >
            <Text
              style={[
                styles.iconeAba,
                aba === 'Pendentes' && styles.abaAtiva,
              ]}
            >
              {aba === 'Pendentes' ? '✓' : '○'}
            </Text>

            <Text
              style={[
                styles.textoAba,
                aba === 'Pendentes' && styles.textoAtivo,
              ]}
            >
              Pendentes
            </Text>
          </TouchableOpacity>

        </View>

        {/* Lista de produtos */}
        <FlatList
          data={produtosFiltrados}
          keyExtractor={(item) => item.id}
          renderItem={({ item }) => (
            <View style={styles.item}>

              <TouchableOpacity
                style={styles.conteudoProduto}
                onPress={() => alternarStatus(item.id)}
              >
                <Text style={styles.iconeItem}>
                  {item.comprado ? '☑' : '○'}
                </Text>

                <Text style={styles.nomeProduto}>
                  {item.nome}
                </Text>
              </TouchableOpacity>

              <TouchableOpacity
                onPress={() => removerProduto(item.id)}
                style={styles.botaoExcluir}
              >
                <Text style={styles.textoExcluir}>
                  ×
                </Text>
              </TouchableOpacity>

            </View>
          )}
          ListEmptyComponent={
            <Text style={{ textAlign: 'center', marginTop: 20 }}>
              {carregado
                ? 'Nenhum produto encontrado.'
                : 'Carregando produtos...'}
            </Text>
          }
        />

      </View>

    </View>
  );
}
